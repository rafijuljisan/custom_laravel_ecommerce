<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Models\Finance\ProfitDistribution;
use App\Services\Finance\DistributionService;
use DomainException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Profit Distributions')]
class Distributions extends Component
{
    use \Livewire\WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    use AuthorizesFinance;

    public string $runPeriodId = '';

    public ?int   $viewId       = null;
    public ?int   $reversingId  = null;
    public string $reverseReason = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_distributions.view');
    }

    public function run(DistributionService $service): void
    {
        $this->authorizeFinance('finance_distributions.create');

        $this->validate(['runPeriodId' => ['required', 'exists:financial_periods,id']]);

        try {
            $distribution = $service->run(FinancialPeriod::findOrFail($this->runPeriodId), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->runPeriodId = '';
        $this->viewId       = $distribution->id;
        session()->flash('success', 'Profit distributed: ' . $distribution->items->count() . ' owner share(s) posted.');
    }

    public function view(int $id): void
    {
        $this->viewId = ProfitDistribution::findOrFail($id)->id;
    }

    public function closeView(): void
    {
        $this->viewId = null;
    }

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_distributions.reverse');
        $this->reversingId   = ProfitDistribution::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason']);
        $this->resetValidation();
    }

    public function confirmReverse(DistributionService $service): void
    {
        $this->authorizeFinance('finance_distributions.reverse');

        $this->validate(['reverseReason' => ['required', 'string', 'min:5', 'max:400']], [
            'reverseReason.required' => 'A reason is required to reverse a distribution.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(ProfitDistribution::findOrFail($this->reversingId), $this->reverseReason, auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            $this->cancelReverse();
            return;
        }

        $this->cancelReverse();
        $this->viewId = null;
        session()->flash('success', 'Distribution reversed.');
    }

    public function render()
    {
        $distributed = ProfitDistribution::pluck('financial_period_id')->all();

        return view('livewire.admin.finance.distributions', [
            'distributions' => ProfitDistribution::with(['period', 'items.owner'])->orderByDesc('id')->paginate($this->perPage),
            'closedUndistributed' => FinancialPeriod::closed()->whereNotIn('id', $distributed)->orderByDesc('starts_on')->get(),
            'viewing'   => $this->viewId ? ProfitDistribution::with(['period', 'items.owner', 'ruleVersion'])->find($this->viewId) : null,
            'symbol'    => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
