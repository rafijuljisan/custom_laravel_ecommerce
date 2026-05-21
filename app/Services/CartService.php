<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    private const KEY = 'cart';

    // ── Read ──────────────────────────────────────────────────────────────────

    /**
     * Return all cart items as a Collection.
     * Used by CartPage, checkout, etc.
     */
    public function all(): Collection
    {
        return collect(session(self::KEY, []));
    }

    /**
     * Alias kept for any code that calls ->get() directly.
     */
    public function get(): Collection
    {
        return $this->all();
    }

    // ── Write ─────────────────────────────────────────────────────────────────

    public function add(int $productId, int $quantity = 1, ?int $variantId = null): void
    {
        $cart = session(self::KEY, []);
        $key  = $productId . '_' . ($variantId ?? 0);

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            // Eager-load images so we can resolve the primary thumbnail
            $product = Product::with('images')->find($productId);
            $variant = $variantId ? ProductVariant::find($variantId) : null;

            // ── Image URL ────────────────────────────────────────────────────
            // Replaced $product->getFirstMediaUrl('products', 'thumb')
            // with the new product_images relationship.
            $primaryImage = $product->images->firstWhere('is_primary', true)
                         ?? $product->images->first();
            $imageUrl = $primaryImage?->url ?? null;
            // ────────────────────────────────────────────────────────────────

            $cart[$key] = [
                'key'        => $key,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'name'       => $product->name,
                'variant'    => $variant
                                    ? "{$variant->attribute_name}: {$variant->attribute_value}"
                                    : null,
                'price'      => ($product->isActiveFlashSale() && $product->flash_price)
                                ? $product->flash_price
                                : ($variant ? $variant->effective_price : $product->selling_price),
                'image'      => $imageUrl,
                'slug'       => $product->slug,
                'quantity'   => $quantity,
            ];
        }

        session([self::KEY => $cart]);
        if (isset($product)) {
            \App\Services\AnalyticsService::trackAddToCart($product, $quantity);
        }
    }

    public function update(string $key, int $quantity): void
    {
        $cart = session(self::KEY, []);

        if (isset($cart[$key])) {
            if ($quantity < 1) {
                unset($cart[$key]);
            } else {
                $cart[$key]['quantity'] = $quantity;
            }
            // ← session must be persisted inside the if-block (was missing in previous version)
            session([self::KEY => $cart]);
        }
    }

    public function remove(string $key): void
    {
        $cart = session(self::KEY, []);
        unset($cart[$key]);
        session([self::KEY => $cart]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    // ── Totals ────────────────────────────────────────────────────────────────

    public function subtotal(): float
    {
        return $this->all()->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    /**
     * Alias so existing code calling ->total() still works.
     */
    public function total(): float
    {
        return $this->subtotal();
    }

    public function count(): int
    {
        return $this->all()->sum(fn($item) => $item['quantity']);
    }
}
