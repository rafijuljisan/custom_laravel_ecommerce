<?php

namespace App\Livewire\Shop;

use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\CartService;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Shared "choose an option" popup for product cards.
 *
 * Rendered once in the shop layout. Cards never render it themselves: the
 * HasCartActions trait (and ProductDetail) dispatch `open-variant-picker`
 * when a product with variants is added to the cart without a variant.
 */
class VariantPicker extends Component
{
    public bool $open = false;
    public ?int $productId = null;

    /** 'cart' = add to cart and confirm; 'buy' = add and open Quick Checkout. */
    public string $mode = 'cart';

    /** True after a successful 'cart' mode add; swaps the list for a confirmation. */
    public bool $added = false;

    public string $error = '';

    #[On('open-variant-picker')]
    public function openPicker(int $productId, string $mode = 'cart'): void
    {
        $available = Product::where('id', $productId)->where('is_active', true)->exists();

        if (! $available) {
            return;
        }

        $this->reset(['added', 'error']);
        $this->productId = $productId;
        $this->mode      = $mode === 'buy' ? 'buy' : 'cart';
        $this->open      = true;
    }

    public function close(): void
    {
        $this->reset(['open', 'productId', 'mode', 'added', 'error']);
    }

    public function choose(int $variantId): void
    {
        $product = $this->loadProduct();

        if (! $product) {
            $this->close();
            return;
        }

        $variant = $product->variants->firstWhere('id', $variantId);

        if (! $variant) {
            $this->error = 'এই অপশনটি পাওয়া যায়নি। অনুগ্রহ করে অন্য একটি নির্বাচন করুন।';
            return;
        }

        if ($variant->isOutOfStock()) {
            $this->error = 'এই অপশনটি এখন স্টকে নেই।';
            return;
        }

        $this->error = '';

        app(CartService::class)->add($product->id, 1, $variant->id);

        // One event_id shared with the browser pixel in the layout's
        // @cart-updated handler so Meta dedupes AddToCart.
        $eventId = (string) Str::uuid();
        AnalyticsService::trackAddToCart($product, 1, $eventId);

        $price = (float) $variant->effective_price;

        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $price,
            quantity: 1,
            currency: 'BDT',
            eventId: $eventId
        );

        if ($this->mode === 'buy') {
            $this->dispatch('buy-now-clicked',
                productId: $product->id,
                name: $product->name,
                price: $price,
                quantity: 1,
                currency: 'BDT'
            );

            $this->close();
            return;
        }

        $this->added = true;
    }

    private function loadProduct(): ?Product
    {
        if (! $this->productId) {
            return null;
        }

        return Product::with(['variants.image'])
            ->where('is_active', true)
            ->find($this->productId);
    }

    public function render()
    {
        return view('livewire.shop.variant-picker', [
            'product' => $this->open ? $this->loadProduct() : null,
        ]);
    }
}
