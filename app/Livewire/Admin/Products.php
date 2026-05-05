<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Manage Products')]
class Products extends Component
{
    use WithPagination;

    public string $stockFilter = 'all';   // all | low | out

    public function delete(int $id): void
    {
        Product::findOrFail($id)->delete();
        session()->flash('success', 'Product deleted successfully!');
    }

    public function render()
    {
        $query = Product::with(['category', 'tags', 'images'])->latest();

        $query->when($this->stockFilter === 'low',  fn($q) => $q->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold'));
        $query->when($this->stockFilter === 'out',  fn($q) => $q->where('stock_quantity', 0));

        $lowStockCount = Product::whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold')->count();
        $outOfStockCount = Product::where('stock_quantity', 0)->count();

        return view('livewire.admin.products', [
            'products'       => $query->paginate(20),
            'lowStockCount'  => $lowStockCount,
            'outOfStockCount'=> $outOfStockCount,
        ]);
    }
}
