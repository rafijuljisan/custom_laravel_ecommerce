<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\AnalyticsService;
use App\Services\CartService;
use Illuminate\Support\Str;

trait HasCartActions
{
    /**
     * Add a product to the cart without opening the Quick Checkout sidebar.
     * $variantId is optional so existing callers keep working.
     */
    public function addToCart(int $productId, ?int $variantId = null): void
    {
        $target = $this->resolveCartTarget($productId, $variantId, 'add_to_cart', 'cart');
        if (! $target) {
            return;
        }
        [$product, $variant] = $target;

        app(CartService::class)->add($productId, 1, $variant?->id);

        // One event_id shared with the browser pixel fire in
        // components/layouts/shop.blade.php's @cart-updated.window handler —
        // required so Meta dedupes AddToCart instead of double-counting it.
        $eventId = (string) Str::uuid();
        AnalyticsService::trackAddToCart($product, 1, $eventId);

        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $this->cartUnitPrice($product, $variant),
            quantity: 1,
            currency: 'BDT',
            eventId: $eventId
        );

        session()->flash('cart_success', 'Added to cart!');
    }

    /**
     * Add a product to the cart AND open the Quick Checkout sidebar.
     */
    public function buyNow(int $productId, ?int $variantId = null): void
    {
        $target = $this->resolveCartTarget($productId, $variantId, 'buy_now', 'buy');
        if (! $target) {
            return;
        }
        [$product, $variant] = $target;

        app(CartService::class)->add($productId, 1, $variant?->id);

        $eventId = (string) Str::uuid();
        AnalyticsService::trackAddToCart($product, 1, $eventId);

        $price = $this->cartUnitPrice($product, $variant);

        // Keep cart-count widgets (header, floating button) in sync
        $this->dispatch('cart-updated',
            productId: $product->id,
            name: $product->name,
            price: $price,
            quantity: 1,
            currency: 'BDT',
            eventId: $eventId
        );

        // Open the Quick Checkout sidebar (layout listens for this specifically)
        $this->dispatch('buy-now-clicked',
            productId: $product->id,
            name: $product->name,
            price: $price,
            quantity: 1,
            currency: 'BDT'
        );
    }

    /**
     * Validate product / variant before touching the cart.
     *
     * @return array{0: Product, 1: ?ProductVariant}|null  null = action aborted
     */
    private function resolveCartTarget(int $productId, ?int $variantId, string $errorKey, string $mode): ?array
    {
        $product = Product::with('variants')->findOrFail($productId);

        // Simple product
        if (! $product->hasVariants()) {
            if ($product->isOutOfStock()) {
                $this->addError($errorKey, 'This product is currently out of stock.');
                return null;
            }
            return [$product, null];
        }

        // Variant product called without a variant (legacy callers): open the old picker popup.
        if ($variantId === null) {
            $this->dispatch('open-variant-picker', productId: $product->id, mode: $mode);
            return null;
        }

        $variant = $product->variants->firstWhere('id', $variantId);

        if (! $variant) {
            $label = $product->variants->first()->attribute_name ?: 'অপশন';
            $this->addError("variant_{$product->id}", "যে কোন {$label} সিলেক্ট করুন");
            return null;
        }

        if ($variant->isOutOfStock()) {
            $this->addError("variant_{$product->id}", 'এই অপশনটি এখন স্টকে নেই');
            return null;
        }

        $this->resetErrorBag("variant_{$product->id}");

        // Avoid a lazy-load inside ProductVariant::getEffectivePriceAttribute()
        $variant->setRelation('product', $product);

        return [$product, $variant];
    }

    /** Same pricing rule as CartService::add(): flash price wins, then variant price, then product price. */
    private function cartUnitPrice(Product $product, ?ProductVariant $variant): float
    {
        if ($product->isActiveFlashSale() && $product->flash_price) {
            return (float) $product->flash_price;
        }

        return $variant
            ? (float) $variant->effective_price
            : (float) $product->effective_price;
    }
}
