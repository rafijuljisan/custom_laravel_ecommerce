<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\InventoryMovement;
use App\Models\Finance\ProductInventory;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Stock Movements')]
class StockMovements extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    #[Url(as: 'product')]
    public string  $productId = '';
    public string  $type      = '';
    public ?string $dateFrom  = null;
    public ?string $dateTo    = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_inventory.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['productId', 'type', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['productId', 'type', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function render()
    {
        $movements = InventoryMovement::query()
            ->when($this->productId !== '', fn ($q) => $q->where('product_id', (int) $this->productId))
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('movement_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('movement_date', '<=', $v))
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.finance.stock-movements', [
            'movements'  => $movements,
            'names'      => Product::whereIn('id', $movements->getCollection()->pluck('product_id')->unique())->pluck('name', 'id'),
            'productList' => Product::whereIn('id', ProductInventory::select('product_id'))->orderBy('name')->get(['id', 'name']),
            'canCost'    => auth()->user()->can('finance_sensitive.view_cost'),
            'symbol'     => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
