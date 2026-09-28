<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\BusinessOwner;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\OwnerWithdrawal;
use App\Services\Finance\OwnerWithdrawalService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Owner Withdrawals')]
class Withdrawals extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public bool    $showForm     = false;
    public string  $business_owner_id = '';
    public ?string $withdrawal_date   = null;
    public string  $amount            = '';
    public string  $financial_account_id = '';
    public string  $reference         = '';
    public string  $notes             = '';

    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_withdrawals.view');
    }

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_withdrawals.create');
        $this->resetForm();
        $this->withdrawal_date = now()->toDateString();
        $this->showForm        = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(OwnerWithdrawalService $service): void
    {
        $this->authorizeFinance('finance_withdrawals.create');

        $this->validate([
            'business_owner_id'    => ['required', Rule::exists('business_owners', 'id')->where('is_active', true)],
            'withdrawal_date'      => ['required', 'date', 'before_or_equal:today'],
            'amount'               => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'financial_account_id' => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'reference'            => ['nullable', 'string', 'max:100'],
            'notes'                => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->create([
                'business_owner_id'    => $this->business_owner_id,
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
        $this->authorizeFinance('finance_withdrawals.reverse');
        $this->reversingId   = OwnerWithdrawal::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason', 'reverseDate']);
        $this->resetValidation();
    }

    public function confirmReverse(OwnerWithdrawalService $service): void
    {
        $this->authorizeFinance('finance_withdrawals.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse a withdrawal.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(OwnerWithdrawal::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (DomainException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Withdrawal reversed.');
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'business_owner_id', 'withdrawal_date', 'amount', 'financial_account_id', 'reference', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $totalsByOwner = OwnerWithdrawal::where('status', 'posted')
            ->selectRaw('business_owner_id, SUM(amount) AS total')
            ->groupBy('business_owner_id')
            ->pluck('total', 'business_owner_id');

        return view('livewire.admin.finance.withdrawals', [
            'withdrawals'   => OwnerWithdrawal::with(['owner', 'account'])->orderByDesc('withdrawal_date')->orderByDesc('id')->paginate($this->perPage),
            'owners'        => BusinessOwner::active()->orderBy('name')->get(),
            'accounts'      => FinancialAccount::active()->orderBy('name')->get(),
            'totalsByOwner' => $totalsByOwner,
            'symbol'        => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
