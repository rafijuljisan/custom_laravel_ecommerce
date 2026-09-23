<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Services\Finance\ProfitCalculator;
use Livewire\Component;

class NetProfit extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_sensitive.view_profit');
    }

    public function render(ProfitCalculator $calculator)
    {
        $period = FinancialPeriod::containing(now())->first() ?? FinancialPeriod::orderByDesc('starts_on')->first();
        $result = $period ? $calculator->resolve($period) : null;

        return view('livewire.admin.finance.widgets.net-profit', [
            'period' => $period,
            'result' => $result,
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
