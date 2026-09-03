<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\CartService;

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
        AnalyticsService::trackAddToCart($product, 1);

        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT'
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
        AnalyticsService::trackAddToCart($product, 1);

        // Keep cart-count widgets (header, floating button) in sync
        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $product->effective_price,
            quantity: 1,
            currency: 'BDT'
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
