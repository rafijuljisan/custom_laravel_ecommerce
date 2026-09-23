<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Investor;
use App\Models\Finance\ProductInvestmentTransaction;
use App\Models\Product;
use App\Services\Finance\InvestmentProfitRuleService;
use App\Services\Finance\InvestmentService;
use DomainException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Product Investments')]
class ProductInvestments extends Component
{
    use AuthorizesFinance;

    public string $productId = '';

    // Transaction form
    public bool    $showTxn        = false;
    public string  $txn_type       = 'investment';
    public string  $txn_investor_id = '';
    public string  $txn_amount     = '';
    public ?string $txn_date       = null;
    public string  $txn_account_id = '';
    public string  $txn_reason     = 'other';
    public string  $txn_reference  = '';
    public string  $txn_notes      = '';

    // Ownership form
    public bool    $showOwnership   = false;
    public ?string $ownership_date  = null;
    public array   $ownershipLines  = [];

    // Rule form
    public bool    $showRule        = false;
    public ?string $rule_date       = null;
    public string  $rule_basis      = 'contribution_margin';
    public bool    $rule_loss_sharing = false;
    public string  $rule_model      = 'investor_first';
    public string  $rule_fixed_pct  = '0';
    public string  $rule_capital_return = 'none';
    public string  $rule_notes      = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_investments.view');
    }

    // ── Transactions ──────────────────────────────────────────

    public function startTxn(): void
    {
        $this->authorizeFinance('finance_investments.manage');
        $this->txn_date = now()->toDateString();
        $this->showTxn  = true;
        $this->resetValidation();
    }

    public function cancelTxn(): void
    {
        $this->showTxn = false;
        $this->resetValidation();
    }

    public function saveTxn(InvestmentService $service): void
    {
        $this->authorizeFinance('finance_investments.manage');

        $this->validate([
            'productId'       => ['required', 'exists:products,id'],
            'txn_type'        => ['required', Rule::in(['investment', 'withdrawal'])],
            'txn_investor_id' => ['nullable', Rule::exists('investors', 'id')->where('is_active', true)],
            'txn_amount'      => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'txn_date'        => ['required', 'date', 'before_or_equal:today'],
            'txn_account_id'  => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'txn_reference'   => ['nullable', 'string', 'max:100'],
            'txn_notes'       => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->recordTransaction([
                'product_id'           => $this->productId,
                'investor_id'          => $this->txn_investor_id ?: null,
                'type'                 => $this->txn_type,
                'withdrawal_reason'    => $this->txn_reason,
                'amount'               => $this->txn_amount,
                'transaction_date'     => $this->txn_date,
                'financial_account_id' => $this->txn_account_id,
                'reference'            => trim($this->txn_reference) ?: null,
                'notes'                => trim($this->txn_notes) ?: null,
            ], auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->cancelTxn();
        session()->flash('success', 'Recorded. Recalculate the ownership split below if this changes it.');
    }

    public function reverseTxn(int $id, InvestmentService $service): void
    {
        $this->authorizeFinance('finance_investments.manage');

        try {
            $service->reverseTransaction(ProductInvestmentTransaction::findOrFail($id), 'Reversed from Product Investments screen', auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Transaction reversed.');
    }

    // ── Ownership ─────────────────────────────────────────────

    public function recomputeOwnership(InvestmentService $service): void
    {
        $this->authorizeFinance('finance_investments.manage');

        if (! $this->productId) {
            session()->flash('error', 'Select a product first.');
            return;
        }

        try {
            $service->recomputeFromTransactions((int) $this->productId, now(), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Ownership split recalculated from capital transactions.');
    }

    public function startOwnership(InvestmentService $service): void
    {
        $this->authorizeFinance('finance_investments.manage');

        $latest = $this->productId ? $service->latestOwnership((int) $this->productId) : null;

        $this->ownership_date = now()->toDateString();
        $this->ownershipLines = $latest
            ? $latest->allocations->map(fn ($a) => ['investor_id' => (string) ($a->investor_id ?? ''), 'percentage' => (string) $a->percentage])->all()
            : [['investor_id' => '', 'percentage' => '100']];
        $this->showOwnership  = true;
        $this->resetValidation();
    }

    public function cancelOwnership(): void
    {
        $this->showOwnership = false;
        $this->resetValidation();
    }

    public function addOwnershipLine(): void
    {
        $this->ownershipLines[] = ['investor_id' => '', 'percentage' => ''];
    }

    public function removeOwnershipLine(int $index): void
    {
        unset($this->ownershipLines[$index]);
        $this->ownershipLines = array_values($this->ownershipLines);
    }

    public function getOwnershipTotalProperty(): float
    {
        return round(collect($this->ownershipLines)->sum(fn ($l) => (float) ($l['percentage'] ?: 0)), 2);
    }

    public function saveOwnership(InvestmentService $service): void
    {
        $this->authorizeFinance('finance_investments.manage');

        $this->validate([
            'productId'                        => ['required', 'exists:products,id'],
            'ownership_date'                    => ['required', 'date'],
            'ownershipLines'                     => ['required', 'array', 'min:1'],
            'ownershipLines.*.percentage'         => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        try {
            $service->saveManualOwnership((int) $this->productId, $this->ownership_date, $this->ownershipLines, auth()->user(), 'Manually set.');
        } catch (DomainException $e) {
            $this->addError('ownershipLines', $e->getMessage());
            return;
        }

        $this->cancelOwnership();
        session()->flash('success', 'Ownership split saved manually.');
    }

    // ── Profit rule ───────────────────────────────────────────

    public function startRule(): void
    {
        $this->authorizeFinance('finance_investment_rules.edit');
        $this->rule_date = now()->toDateString();
        $this->showRule  = true;
        $this->resetValidation();
    }

    public function cancelRule(): void
    {
        $this->showRule = false;
        $this->resetValidation();
    }

    public function saveRule(InvestmentProfitRuleService $service): void
    {
        $this->authorizeFinance('finance_investment_rules.edit');

        $this->validate([
            'productId'      => ['required', 'exists:products,id'],
            'rule_date'      => ['required', 'date'],
            'rule_basis'     => ['required', Rule::in(array_keys(config('finance.investment_basis')))],
            'rule_model'     => ['required', Rule::in(array_keys(config('finance.investment_models')))],
            'rule_fixed_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'rule_capital_return' => ['required', Rule::in(array_keys(config('finance.capital_return_modes')))],
            'rule_notes'     => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->saveVersion((int) $this->productId, [
                'effective_from'       => $this->rule_date,
                'basis'                => $this->rule_basis,
                'loss_sharing'         => $this->rule_loss_sharing,
                'model'                => $this->rule_model,
                'fixed_deduction_pct'  => $this->rule_fixed_pct,
                'capital_return_mode'  => $this->rule_capital_return,
                'notes'                => trim($this->rule_notes) ?: null,
            ], auth()->user());
        } catch (DomainException $e) {
            $this->addError('rule_fixed_pct', $e->getMessage());
            return;
        }

        $this->cancelRule();
        session()->flash('success', 'Profit-sharing rule saved.');
    }

    public function render(InvestmentService $investment, InvestmentProfitRuleService $ruleService)
    {
        $productId = $this->productId ? (int) $this->productId : null;

        return view('livewire.admin.finance.product-investments', [
            'products'    => Product::orderBy('name')->get(['id', 'name']),
            'investors'   => Investor::active()->orderBy('name')->get(),
            'accounts'    => FinancialAccount::active()->orderBy('name')->get(),
            'transactions' => $productId ? ProductInvestmentTransaction::with('investor')->where('product_id', $productId)->orderByDesc('transaction_date')->orderByDesc('id')->get() : collect(),
            'balances'    => $productId ? $investment->balances($productId) : [],
            'ownership'   => $productId ? $investment->latestOwnership($productId) : null,
            'rule'        => $productId ? $ruleService->latest($productId) : null,
            'symbol'      => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
