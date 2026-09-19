<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\CartService;
use Illuminate\Support\Str;

trait HasCartActions
{
    /**
     * Add a product to the cart without opening the Quick Checkout sidebar.
     */
    public function addToCart(int $productId): void
    {
        $product = Product::findOrFail($productId);

        if ($product->isOutOfStock()) {
            $this->addError('add_to_cart', 'This product is currently out of stock.');
            return;
        }

        app(CartService::class)->add($productId, 1);

        // One event_id shared with the browser pixel fire in
        // components/layouts/shop.blade.php's @cart-updated.window handler —
        // required so Meta dedupes AddToCart instead of double-counting it.
        $eventId = (string) Str::uuid();
        AnalyticsService::trackAddToCart($product, 1, $eventId);

        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT',
            eventId: $eventId
        );

        session()->flash('cart_success', 'Added to cart!');
    }

    /**
     * Add a product to the cart AND open the Quick Checkout sidebar.
     */
    public function buyNow(int $productId): void
    {
        $product = Product::findOrFail($productId);

        if ($product->isOutOfStock()) {
            $this->addError('buy_now', 'This product is currently out of stock.');
            return;
        }

        app(CartService::class)->add($productId, 1);

        $eventId = (string) Str::uuid();
        AnalyticsService::trackAddToCart($product, 1, $eventId);

        // Keep cart-count widgets (header, floating button) in sync
        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT',
            eventId: $eventId
        );

        // Open the Quick Checkout sidebar (layout listens for this specifically)
        $this->dispatch('buy-now-clicked',
            productId: $product->id,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT'
        );
    }
}
