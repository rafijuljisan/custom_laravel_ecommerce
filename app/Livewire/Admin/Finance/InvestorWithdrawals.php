<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\Investor;
use App\Models\Finance\InvestorWithdrawal;
use App\Services\Finance\InvestorWithdrawalService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Investor Withdrawals')]
class InvestorWithdrawals extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public bool    $showForm  = false;
    public string  $investor_id = '';
    public ?string $withdrawal_date = null;
    public string  $amount = '';
    public string  $financial_account_id = '';
    public string  $reference = '';
    public string  $notes = '';

    public ?int    $reversingId = null;
    public string  $reverseReason = '';
    public ?string $reverseDate = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_investor_withdrawals.view');
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_investor_withdrawals.create');
        $this->resetForm();
        $this->withdrawal_date = now()->toDateString();
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(InvestorWithdrawalService $service): void
    {
        $this->authorizeFinance('finance_investor_withdrawals.create');

        $this->validate([
            'investor_id'          => ['required', Rule::exists('investors', 'id')->where('is_active', true)],
            'withdrawal_date'      => ['required', 'date', 'before_or_equal:today'],
            'amount'               => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'financial_account_id' => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'reference'            => ['nullable', 'string', 'max:100'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->create([
                'investor_id'          => $this->investor_id,
                'withdrawal_date'      => $this->withdrawal_date,
                'amount'               => $this->amount,
                'financial_account_id' => $this->financial_account_id,
                'reference'            => trim($this->reference) ?: null,
                'notes'                => trim($this->notes) ?: null,
            ], auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', 'Withdrawal recorded.');
    }

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_investor_withdrawals.reverse');
        $this->reversingId   = InvestorWithdrawal::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason', 'reverseDate']);
        $this->resetValidation();
    }

    public function confirmReverse(InvestorWithdrawalService $service): void
    {
        $this->authorizeFinance('finance_investor_withdrawals.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ]);

        try {
            $service->reverse(InvestorWithdrawal::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (DomainException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Withdrawal reversed.');
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'investor_id', 'withdrawal_date', 'amount', 'financial_account_id', 'reference', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $totals = InvestorWithdrawal::where('status', 'posted')->selectRaw('investor_id, SUM(amount) AS total')->groupBy('investor_id')->pluck('total', 'investor_id');

        return view('livewire.admin.finance.investor-withdrawals', [
            'withdrawals' => InvestorWithdrawal::with(['investor', 'account'])->orderByDesc('withdrawal_date')->orderByDesc('id')->paginate($this->perPage),
            'investors'   => Investor::active()->orderBy('name')->get(),
            'accounts'    => FinancialAccount::active()->orderBy('name')->get(),
            'totals'      => $totals,
            'symbol'      => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
