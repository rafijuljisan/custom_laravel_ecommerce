<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use App\Services\Finance\LedgerService;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Ledger')]
class Ledger extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // ── Filters ───────────────────────────────────────────────
    public ?string $dateFrom  = null;
    public ?string $dateTo    = null;
    public string  $accountId = '';
    public string  $entryType = '';
    public string  $direction = '';
    public string  $search    = '';

    // ── Adjustment form ───────────────────────────────────────
    public bool   $showAdjust        = false;
    public string $adjustToken       = '';
    public ?string $adj_date         = null;
    public string $adj_direction     = 'in';
    public string $adj_amount        = '';
    public string $adj_account_id    = '';
    public string $adj_pl_class      = 'none';
    public string $adj_category_id   = '';
    public string $adj_expense_type  = '';
    public string $adj_description   = '';

    // ── Reversal ──────────────────────────────────────────────
    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_ledger.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['dateFrom', 'dateTo', 'accountId', 'entryType', 'direction', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['dateFrom', 'dateTo', 'accountId', 'entryType', 'direction', 'search']);
        $this->resetPage();
    }

    // ── Adjustment ────────────────────────────────────────────

    public function openAdjust(): void
    {
        $this->authorizeFinance('finance_ledger.adjust');

        $this->resetAdjust();
        $this->adj_date    = now()->toDateString();
        $this->adjustToken = (string) Str::uuid();
        $this->showAdjust  = true;
    }

    public function cancelAdjust(): void
    {
        $this->resetAdjust();
    }

    public function saveAdjustment(LedgerService $ledger): void
    {
        $this->authorizeFinance('finance_ledger.adjust');

        $this->validate([
            'adj_date'         => ['required', 'date'],
            'adj_direction'    => ['required', Rule::in(['in', 'out'])],
            'adj_amount'       => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'adj_account_id'   => ['nullable', 'exists:financial_accounts,id'],
            'adj_pl_class'     => ['required', Rule::in(config('finance.pl_classes'))],
            'adj_category_id'  => ['nullable', 'exists:expense_categories,id'],
            'adj_expense_type' => ['nullable', Rule::in(array_keys(config('finance.expense_types')))],
            'adj_description'  => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'adj_description.required' => 'Explain why this adjustment is needed.',
            'adj_description.min'      => 'Please describe the reason in a few words.',
        ]);

        $accountId = $this->adj_account_id === '' ? null : (int) $this->adj_account_id;

        if ($this->adj_pl_class === 'none' && ! $accountId) {
            $this->addError('adj_account_id', 'Choose an account, or pick a profit impact. Otherwise this entry changes nothing.');
            return;
        }

        $usesCategory = in_array($this->adj_pl_class, ['expense', 'cogs'], true);

        try {
            $ledger->post([
                'entry_type'           => 'adjustment',
                'pl_class'             => $this->adj_pl_class,
                'direction'            => $this->adj_direction,
                'amount'               => $this->adj_amount,
                'entry_date'           => $this->adj_date,
                'financial_account_id' => $accountId,
                'expense_category_id'  => $usesCategory && $this->adj_category_id !== '' ? (int) $this->adj_category_id : null,
                'expense_type'         => $usesCategory && $this->adj_expense_type !== '' ? $this->adj_expense_type : null,
                'source_key'           => 'adjustment:' . $this->adjustToken, // blocks double submit
                'description'          => 'Adjustment: ' . trim($this->adj_description),
            ]);
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetAdjust();
        session()->flash('success', 'Adjustment posted.');
    }

    // ── Reversal ──────────────────────────────────────────────

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_ledger.reverse');

        $entry = LedgerEntry::findOrFail($id);

        if ($message = $this->reverseBlocker($entry)) {
            session()->flash('error', $message);
            return;
        }

        $this->reversingId   = $entry->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reversingId   = null;
        $this->reverseReason = '';
        $this->reverseDate   = null;
        $this->resetValidation();
    }

    public function confirmReverse(LedgerService $ledger): void
    {
        $this->authorizeFinance('finance_ledger.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse an entry.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        $entry = LedgerEntry::findOrFail($this->reversingId);

        if ($message = $this->reverseBlocker($entry)) {
            session()->flash('error', $message);
            $this->cancelReverse();
            return;
        }

        if (Carbon::parse($this->reverseDate)->lt($entry->entry_date)) {
            $this->addError('reverseDate', 'The reversal cannot be dated before the original entry.');
            return;
        }

        try {
            $ledger->reverse($entry, $this->reverseReason, $this->reverseDate);
        } catch (DomainException|InvalidArgumentException $e) {
            // Includes PeriodClosedException: choose a date in an open period.
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Entry reversed.');
    }

    private function reverseBlocker(LedgerEntry $entry): ?string
    {
        if ($entry->isReversal()) {
            return 'A reversal cannot be reversed. Post a new adjustment instead.';
        }

        if (in_array($entry->reference_type, ['expense', 'finance_transfer', 'purchase_payment', 'courier_settlement', 'inventory_movement', 'order_return'], true)) {
            return 'This entry belongs to another record. Reverse it from its own screen (Expenses, Transfers, Purchases, Settlements or Returns) so everything stays in sync.';
        }

        if ($entry->entry_type === 'opening_balance') {
            return 'Opening balances cannot be reversed. Post an adjustment instead.';
        }

        if ($entry->reversedBy()->exists()) {
            return 'This entry has already been reversed.';
        }

        return null;
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetAdjust(): void
    {
        $this->reset([
            'showAdjust', 'adjustToken', 'adj_date', 'adj_direction', 'adj_amount',
            'adj_account_id', 'adj_pl_class', 'adj_category_id', 'adj_expense_type', 'adj_description',
        ]);
        $this->resetValidation();
    }

    private function filteredQuery(): Builder
    {
        return LedgerEntry::query()
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('entry_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('entry_date', '<=', $v))
            ->when($this->accountId !== '', fn ($q) => $q->where('financial_account_id', (int) $this->accountId))
            ->when($this->entryType !== '', fn ($q) => $q->where('entry_type', $this->entryType))
            ->when($this->direction !== '', fn ($q) => $q->where('direction', $this->direction))
            ->when($this->search !== '', function ($q) {
                $term = str_replace(['%', '_'], ['\%', '\_'], $this->search);
                $q->where('description', 'like', "%{$term}%");
            });
    }

    public function exportCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeFinance('finance_ledger.view');

        $entries  = $this->filteredQuery()->with(['account', 'category'])->orderBy('entry_date')->orderBy('id')->get();
        $filename = 'ledger-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($entries) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Date', 'Type', 'Direction', 'Amount', 'Account', 'Category', 'Description', 'Reference']);

            foreach ($entries as $e) {
                fputcsv($handle, [
                    $e->entry_date->format('Y-m-d'),
                    $e->entry_type_label,
                    $e->direction,
                    number_format((float) $e->amount, 2, '.', ''),
                    $e->account?->name,
                    $e->category?->name,
                    $e->description,
                    $e->reference_type ? "{$e->reference_type}#{$e->reference_id}" : '',
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $totals = $this->filteredQuery()
            ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in'  THEN amount END), 0) AS total_in,
                         COALESCE(SUM(CASE WHEN direction = 'out' THEN amount END), 0) AS total_out")
            ->first();

        $entries = $this->filteredQuery()
            ->with(['account', 'category', 'reversedBy', 'reverses'])
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $categoryOptions = ExpenseCategory::active()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => ['id' => $c->id, 'label' => $c->parent ? "{$c->parent->name} › {$c->name}" : $c->name])
            ->sortBy('label')
            ->values();

        return view('livewire.admin.finance.ledger', [
            'entries'         => $entries,
            'totalIn'         => (float) $totals->total_in,
            'totalOut'        => (float) $totals->total_out,
            'accounts'        => FinancialAccount::orderBy('name')->get(['id', 'name', 'is_active']),
            'categoryOptions' => $categoryOptions,
            'reversingEntry'  => $this->reversingId ? LedgerEntry::with('account')->find($this->reversingId) : null,
            'symbol'          => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
