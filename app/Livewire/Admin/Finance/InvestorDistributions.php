<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\InvestorDistribution;
use App\Models\Product;
use App\Services\Finance\InvestorDistributionService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Investor Distributions')]
class InvestorDistributions extends Component
{
    use \Livewire\WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    use AuthorizesFinance;

    public string $runProductId = '';
    public string $runPeriodId  = '';
    public ?int   $viewId       = null;
    public ?int   $reversingId  = null;
    public string $reverseReason = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_investor_distributions.view');
    }

    public function run(InvestorDistributionService $service): void
    {
        $this->authorizeFinance('finance_investor_distributions.create');

        $this->validate([
            'runProductId' => ['required', 'exists:products,id'],
            'runPeriodId'  => ['required', 'exists:financial_periods,id'],
        ]);

        try {
            $distribution = $service->run(Product::findOrFail($this->runProductId), FinancialPeriod::findOrFail($this->runPeriodId), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->reset(['runProductId', 'runPeriodId']);
        $this->viewId = $distribution->id;
        session()->flash('success', 'Investor distribution posted. Run the business Profit Distribution for this period AFTER this, so Net Profit already excludes it.');
    }

    public function view(int $id): void
    {
        $this->viewId = InvestorDistribution::findOrFail($id)->id;
    }

    public function closeView(): void
    {
        $this->viewId = null;
    }

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_investor_distributions.reverse');
        $this->reversingId   = InvestorDistribution::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason']);
        $this->resetValidation();
    }

    public function confirmReverse(InvestorDistributionService $service): void
    {
        $this->authorizeFinance('finance_investor_distributions.reverse');

        $this->validate(['reverseReason' => ['required', 'string', 'min:5', 'max:400']], [
            'reverseReason.required' => 'A reason is required.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(InvestorDistribution::findOrFail($this->reversingId), $this->reverseReason, auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            $this->cancelReverse();
            return;
        }

        $this->cancelReverse();
        $this->viewId = null;
        session()->flash('success', 'Investor distribution reversed.');
    }

    public function render()
    {
        return view('livewire.admin.finance.investor-distributions', [
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'periods'  => FinancialPeriod::closed()->orderByDesc('starts_on')->get(),
            'distributions' => InvestorDistribution::with(['product', 'period', 'items.investor'])->orderByDesc('id')->paginate($this->perPage),
            'viewing'  => $this->viewId ? InvestorDistribution::with(['product', 'period', 'items.investor'])->find($this->viewId) : null,
            'symbol'   => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
