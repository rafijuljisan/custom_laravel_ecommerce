<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinancialPeriod;
use App\Services\Finance\PeriodService;
use Illuminate\Support\Carbon;
use Livewire\Component;

class PeriodStatus extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_periods.view');
    }

    public function render()
    {
        return view('livewire.admin.finance.widgets.period-status', [
            'current' => app(PeriodService::class)->forDate(Carbon::today()),
            'overdue' => FinancialPeriod::open()->where('ends_on', '<', Carbon::today()->toDateString())->count(),
        ]);
    }
}
