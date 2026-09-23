<?php

namespace App\Livewire\Admin\Finance\Widgets;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\ProductInventory;
use Livewire\Component;

class InventoryValue extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_sensitive.view_cost');
    }

    public function render()
    {
        return view('livewire.admin.finance.widgets.inventory-value', [
            'value'    => (float) ProductInventory::sum('inventory_value'),
            'units'    => (int) ProductInventory::where('qty_on_hand', '>', 0)->sum('qty_on_hand'),
            'negative' => ProductInventory::where('qty_on_hand', '<', 0)->count(),
            'symbol'   => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
