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

            // Self-heal: if this item was added before image resolution
            // was fixed (or the product had no image at the time), retry
            // resolving it now instead of leaving it permanently null.
            if (empty($cart[$key]['image'])) {
                $product = Product::with('images')->find($productId);
                if ($product) {
                    $cart[$key]['image'] = $this->resolveProductImageUrl($product);
                }
            }

            // Self-heal: is_free_shipping may be missing (item was added
            // before this feature existed) or stale (admin toggled the
            // product's flag after it was already sitting in the cart).
            // Always re-check against the live product record so an
            // in-progress cart reflects the current admin setting.
            $freshProduct = $product ?? Product::find($productId);
            if ($freshProduct) {
                $cart[$key]['is_free_shipping'] = (bool) $freshProduct->is_free_shipping;
            }
        } else {
            // Eager-load images so we can resolve the primary thumbnail
            $product = Product::with('images')->find($productId);
            $variant = $variantId ? ProductVariant::find($variantId) : null;

            $imageUrl = $this->resolveProductImageUrl($product);

                        $cart[$key] = [
                'key'              => $key,
                'product_id'       => $productId,
                'variant_id'       => $variantId,
                'name'             => $product->name,
                'variant'          => $variant
                                        ? "{$variant->attribute_name}: {$variant->attribute_value}"
                                        : null,
                'price'            => ($product->isActiveFlashSale() && $product->flash_price)
                                    ? $product->flash_price
                                    : ($variant ? $variant->effective_price : $product->selling_price),
                'image'            => $imageUrl,
                'slug'             => $product->slug,
                'quantity'         => $quantity,
                'is_free_shipping' => (bool) $product->is_free_shipping,
            ];
        }

        session([self::KEY => $cart]);
        if (isset($product)) {
            \App\Services\AnalyticsService::trackAddToCart($product, $quantity);
        }
    }

    /**
     * Resolve a product's primary thumbnail URL.
     *
     * Tries Spatie Media Library first (current image source, has
     * WebP/thumb conversions — same resolution order as the product-card
     * partial), then falls back to the legacy ProductImage relation
     * for backward compatibility with older records.
     */
    private function resolveProductImageUrl(?Product $product): ?string
    {
        if (! $product) {
            return null;
        }

        $mediaImages = $product->getMedia('images');

        if ($mediaImages->isNotEmpty()) {
            $primaryMedia = $mediaImages->first(fn($m) => $m->getCustomProperty('is_primary', false))
                            ?? $mediaImages->first();
            return $primaryMedia->getUrl('thumb');
        }

        $primaryImage = $product->images->firstWhere('is_primary', true)
                     ?? $product->images->first();

        return $primaryImage?->url ?? null;
    }

        public function update(string $key, int $quantity): void
    {
        $cart = session(self::KEY, []);

        if (isset($cart[$key])) {
            if ($quantity < 1) {
                unset($cart[$key]);
            } else {
                $cart[$key]['quantity'] = $quantity;

                // Self-heal: keep is_free_shipping in sync with the live
                // product record in case it was toggled after this item
                // was added to the cart (same reasoning as in add()).
                if (! empty($cart[$key]['product_id'])) {
                    $product = Product::find($cart[$key]['product_id']);
                    if ($product) {
                        $cart[$key]['is_free_shipping'] = (bool) $product->is_free_shipping;
                    }
                }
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

    /**
     * True only if the cart is non-empty AND every line item is individually
     * flagged as free-shipping-eligible. A single non-eligible item in the
     * cart disqualifies the whole order — this is intentionally "all or
     * nothing", not a per-item shipping split.
     */
    public function allItemsFreeShipping(): bool
    {
        $items = $this->all();

        if ($items->isEmpty()) {
            return false;
        }

        return $items->every(fn ($item) => (bool) ($item['is_free_shipping'] ?? false));
    }
}
