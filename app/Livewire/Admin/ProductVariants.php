<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use App\Models\ProductVariant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.admin')]
#[Title('Manage Product Variants')]
class ProductVariants extends Component
{
    public Product $product;

    // Form fields
    public $sku = '';
    public $attribute_name = '';
    public $attribute_value = '';
    public $price_adjustment = 0;
    public $stock_quantity = 0;

    public function mount(Product $product)
    {
        $this->product = $product;
    }

    public function save()
    {
        $this->validate([
            'sku' => 'required|string|unique:product_variants,sku',
            'attribute_name' => 'required|string|max:50', // e.g., 'Size', 'Weight'
            'attribute_value' => 'required|string|max:50', // e.g., '500ml', '1kg'
            'price_adjustment' => 'required|numeric', // Can be negative or positive
            'stock_quantity' => 'required|integer|min:0',
        ]);

        $this->product->variants()->create([
            'sku' => strtoupper($this->sku),
            'attribute_name' => $this->attribute_name,
            'attribute_value' => $this->attribute_value,
            'price_adjustment' => $this->price_adjustment,
            'stock_quantity' => $this->stock_quantity,
        ]);

        $this->reset(['sku', 'attribute_name', 'attribute_value', 'price_adjustment', 'stock_quantity']);
        $this->price_adjustment = 0;
        $this->stock_quantity = 0;

        session()->flash('success', 'Variant successfully added!');
    }

    public function delete($id)
    {
        ProductVariant::findOrFail($id)->delete();
        session()->flash('success', 'Variant deleted!');
    }

    public function render()
    {
        return view('livewire.admin.product-variants', [
            'variants' => $this->product->variants()->latest()->get(),
        ]);
    }
}
