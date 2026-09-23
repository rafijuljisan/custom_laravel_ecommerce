<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Purchase;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Payables extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_purchases.view');
    }

    public function render()
    {
        $byVendor = Purchase::query()
            ->join('vendors', 'vendors.id', '=', 'purchases.vendor_id')
            ->where('purchases.status', Purchase::STATUS_RECEIVED)
            ->whereRaw('purchases.total - purchases.paid_amount > 0.004')
            ->groupBy('vendors.id', 'vendors.name')
            ->select('vendors.name', DB::raw('SUM(purchases.total - purchases.paid_amount) AS due'))
            ->orderByDesc('due')
            ->take(5)
            ->get();

        $total = (float) Purchase::where('status', Purchase::STATUS_RECEIVED)
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) AS due')
            ->value('due');

        return view('livewire.admin.finance.widgets.payables', [
            'byVendor' => $byVendor,
            'total'    => $total,
            'symbol'   => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
