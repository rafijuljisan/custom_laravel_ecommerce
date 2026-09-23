<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\InvestorDistributionItem;
use App\Models\Finance\InvestorWithdrawal;
use Livewire\Component;

class InvestorSummary extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_investors.view');
    }

    public function render()
    {
        $distributed = InvestorDistributionItem::whereNotNull('investor_id')
            ->whereHas('distribution', fn ($q) => $q->where('status', 'posted'))
            ->selectRaw('investor_id, SUM(amount) AS total')->groupBy('investor_id')->pluck('total', 'investor_id');

        $withdrawn = InvestorWithdrawal::where('status', 'posted')
            ->selectRaw('investor_id, SUM(amount) AS total')->groupBy('investor_id')->pluck('total', 'investor_id');

        $ids  = $distributed->keys()->merge($withdrawn->keys())->unique();
        $names = \App\Models\Finance\Investor::whereIn('id', $ids)->pluck('name', 'id');

        $rows = $ids->map(fn ($id) => [
            'name'        => $names[$id] ?? "Investor #{$id}",
            'distributed' => (float) ($distributed[$id] ?? 0),
            'withdrawn'   => (float) ($withdrawn[$id] ?? 0),
        ]);

        return view('livewire.admin.finance.widgets.investor-summary', [
            'rows'   => $rows,
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
