<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Product;
use App\Services\CartService;

#[Layout('components.layouts.shop')]
#[Title('Product')]
class ProductDetail extends Component
{
    public Product $product;
    public ?int $selectedVariantId = null;
    public int $quantity = 1;

    public function mount(string $slug): void
    {
        $this->product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->with(['category', 'variants', 'attributes', 'tags'])
            ->firstOrFail();

        // Auto-select first variant if exists
        $first = $this->product->variants->first();
        if ($first) {
            $this->selectedVariantId = $first->id;
        }
    }

    public function selectVariant(int $variantId): void
    {
        $this->selectedVariantId = $variantId;
    }

    public function incrementQty(): void
    {
        $this->quantity++;
    }

    public function decrementQty(): void
    {
        if ($this->quantity > 1) $this->quantity--;
    }

    public function addToCart(): void
    {
        app(CartService::class)->add(
            $this->product->id,
            $this->quantity,
            $this->selectedVariantId
        );
        $this->dispatch('cart-updated');
        session()->flash('cart_success', 'Added to cart!');
    }

    public function buyNow(): void
    {
        app(CartService::class)->add(
            $this->product->id,
            $this->quantity,
            $this->selectedVariantId
        );
        $this->dispatch('cart-updated');
        redirect()->route('cart'); // <-- Removed "return"
    }

    public function getSelectedVariantProperty()
    {
        if (!$this->selectedVariantId) return null;
        return $this->product->variants->firstWhere('id', $this->selectedVariantId);
    }

    public function getEffectivePriceProperty(): float
    {
        if ($this->selectedVariant) {
            return $this->selectedVariant->effective_price;
        }
        return $this->product->selling_price;
    }

    public function render()
    {
        $related = Product::where('category_id', $this->product->category_id)
            ->where('id', '!=', $this->product->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        return view('livewire.shop.product-detail', compact('related'));
    }
}
