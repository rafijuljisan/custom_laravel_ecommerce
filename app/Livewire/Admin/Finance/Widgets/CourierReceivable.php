<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Services\Finance\CourierSettlementService;
use Livewire\Component;

class CourierReceivable extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_settlements.view');
    }

    public function render()
    {
        $rows = app(CourierSettlementService::class)
            ->unsettledDeliveredQuery()
            ->selectRaw("COALESCE(courier, 'direct') AS courier_key, COUNT(*) AS parcels, COALESCE(SUM(total), 0) AS amount")
            ->groupBy('courier')
            ->orderByDesc('amount')
            ->get();

        return view('livewire.admin.finance.widgets.courier-receivable', [
            'rows'   => $rows,
            'total'  => (float) $rows->sum('amount'),
            'symbol' => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
