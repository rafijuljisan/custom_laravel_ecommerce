<?php
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Manage Products')]
class Products extends Component
{
    public function delete(int $id): void
    {
        Product::findOrFail($id)->delete();
        session()->flash('success', 'Product deleted successfully!');
    }

    public function render()
    {
        return view('livewire.admin.products', [
            'products' => Product::with(['category', 'tags'])->latest()->paginate(20),
        ]);
    }
}
