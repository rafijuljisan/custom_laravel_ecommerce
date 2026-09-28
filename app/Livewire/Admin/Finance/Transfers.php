<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinanceTransfer;
use App\Models\Finance\FinancialAccount;
use App\Services\Finance\LedgerService;
use App\Services\Finance\TransferService;
use DomainException;
use InvalidArgumentException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Transfers')]
class Transfers extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // Filters
    public ?string $dateFrom  = null;
    public ?string $dateTo    = null;
    public string  $accountId = '';

    // Form
    public bool    $showForm        = false;
    public ?string $transfer_date   = null;
    public string  $from_account_id = '';
    public string  $to_account_id   = '';
    public string  $amount          = '';
    public string  $fee             = '0';
    public string  $reference       = '';
    public string  $notes           = '';

    // Reverse modal
    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_transfers.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['dateFrom', 'dateTo', 'accountId'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['dateFrom', 'dateTo', 'accountId']);
        $this->resetPage();
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_transfers.create');

        $this->resetForm();
        $this->transfer_date = now()->toDateString();
        $this->showForm      = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(TransferService $service): void
    {
        $this->authorizeFinance('finance_transfers.create');

        $activeAccount = Rule::exists('financial_accounts', 'id')->where('is_active', true);

        $this->validate([
            'transfer_date'   => ['required', 'date', 'before_or_equal:today'],
            'from_account_id' => ['required', $activeAccount],
            'to_account_id'   => ['required', $activeAccount, 'different:from_account_id'],
            'amount'          => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'fee'             => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'reference'       => ['nullable', 'string', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:500'],
        ], [
            'to_account_id.different' => 'Choose two different accounts.',
        ]);

        try {
            $service->create([
                'transfer_date'   => $this->transfer_date,
                'from_account_id' => $this->from_account_id,
                'to_account_id'   => $this->to_account_id,
                'amount'          => $this->amount,
                'fee'             => $this->fee === '' ? 0 : $this->fee,
                'reference'       => trim($this->reference) ?: null,
                'notes'           => trim($this->notes) ?: null,
            ], auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', 'Transfer recorded.');
    }

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_transfers.reverse');

        $transfer = FinanceTransfer::findOrFail($id);

        if (! $transfer->isCompleted()) {
            session()->flash('error', 'This transfer has already been reversed.');
            return;
        }

        $this->reversingId   = $transfer->id;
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

    public function confirmReverse(TransferService $service): void
    {
        $this->authorizeFinance('finance_transfers.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse a transfer.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(FinanceTransfer::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Transfer reversed.');
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'transfer_date', 'from_account_id', 'to_account_id', 'amount', 'fee', 'reference', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $transfers = FinanceTransfer::query()
            ->with(['from', 'to', 'creator'])
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('transfer_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('transfer_date', '<=', $v))
            ->when($this->accountId !== '', fn ($q) => $q->where(fn ($qq) => $qq
                ->where('from_account_id', (int) $this->accountId)
                ->orWhere('to_account_id', (int) $this->accountId)))
            ->orderByDesc('transfer_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.finance.transfers', [
            'transfers'       => $transfers,
            'accounts'        => FinancialAccount::orderBy('name')->get(['id', 'name', 'is_active']),
            'balances'        => app(LedgerService::class)->accountBalances(),
            'reversingTransfer' => $this->reversingId ? FinanceTransfer::with(['from', 'to'])->find($this->reversingId) : null,
            'symbol'          => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
