<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Services\Finance\AccountService;
use App\Services\Finance\LedgerService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Finance Accounts')]
class Accounts extends Component
{
    use AuthorizesFinance;

    public bool   $showForm     = false;
    public bool   $showArchived = false;
    public ?int   $editingId    = null;

    public string  $name                 = '';
    public string  $type                 = 'cash';
    public string  $account_number       = '';
    public string  $opening_balance      = '0';
    public ?string $opening_balance_date = null;
    public string  $notes                = '';
    public         $sort_order           = 0;

    public function mount(): void
    {
        $this->authorizeFinance('finance_accounts.view');
    }

    // ── Form ──────────────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_accounts.create');

        $this->resetForm();
        $this->opening_balance_date = now()->toDateString();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_accounts.edit');

        $account = FinancialAccount::findOrFail($id);

        $this->resetForm();
        $this->editingId      = $account->id;
        $this->name           = $account->name;
        $this->type           = $account->type;
        $this->account_number = (string) $account->account_number;
        $this->notes          = (string) $account->notes;
        $this->sort_order     = $account->sort_order;
        $this->showForm       = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(AccountService $accounts): void
    {
        $this->authorizeFinance($this->editingId ? 'finance_accounts.edit' : 'finance_accounts.create');

        $rules = [
            'name'           => ['required', 'string', 'max:100', Rule::unique('financial_accounts', 'name')->ignore($this->editingId)],
            'type'           => ['required', Rule::in(array_keys(config('finance.account_types')))],
            'account_number' => ['nullable', 'string', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:1000'],
            'sort_order'     => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];

        if (! $this->editingId) {
            $rules['opening_balance']      = ['required', 'numeric', 'min:-999999999', 'max:999999999'];
            $rules['opening_balance_date'] = ['nullable', 'date'];
        }

        $this->validate($rules);

        $payload = [
            'name'                 => $this->name,
            'type'                 => $this->type,
            'account_number'       => $this->account_number ?: null,
            'notes'                => $this->notes ?: null,
            'sort_order'           => (int) $this->sort_order,
            'opening_balance'      => $this->opening_balance,
            'opening_balance_date' => $this->opening_balance_date,
        ];

        try {
            if ($this->editingId) {
                $accounts->update(FinancialAccount::findOrFail($this->editingId), $payload);
                $message = 'Account updated.';
            } else {
                $accounts->create($payload);
                $message = 'Account created.';
            }
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    // ── Archive / Restore ─────────────────────────────────────

    public function archive(int $id, AccountService $accounts): void
    {
        $this->authorizeFinance('finance_accounts.archive');

        try {
            $accounts->archive(FinancialAccount::findOrFail($id));
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Account archived.');
    }

    public function restore(int $id, AccountService $accounts): void
    {
        $this->authorizeFinance('finance_accounts.archive');

        $accounts->restore(FinancialAccount::findOrFail($id));
        session()->flash('success', 'Account restored.');
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'editingId', 'name', 'type', 'account_number',
            'opening_balance', 'opening_balance_date', 'notes', 'sort_order',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $balances = app(LedgerService::class)->accountBalances();

        $accounts = FinancialAccount::query()
            ->when(! $this->showArchived, fn ($q) => $q->active())
            ->orderByDesc('is_active')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $total = round(
            $accounts->where('is_active', true)->sum(fn ($a) => (float) ($balances[$a->id] ?? 0)),
            2
        );

        return view('livewire.admin.finance.accounts', [
            'accounts' => $accounts,
            'balances' => $balances,
            'total'    => $total,
            'symbol'   => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
