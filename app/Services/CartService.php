<?php
namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    private const KEY = 'cart';

    public function all(): Collection
    {
        return collect(session(self::KEY, []));
    }

    public function add(int $productId, int $quantity = 1, ?int $variantId = null): void
    {
        $cart = session(self::KEY, []);
        $key  = $productId . '_' . ($variantId ?? 0);

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] += $quantity;
        } else {
            $product = Product::find($productId);
            $variant = $variantId ? ProductVariant::find($variantId) : null;

            $cart[$key] = [
                'key'        => $key,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'name'       => $product->name,
                'variant'    => $variant ? "{$variant->attribute_name}: {$variant->attribute_value}" : null,
                'price'      => $variant ? $variant->effective_price : $product->selling_price,
                'image'      => $product->getFirstMediaUrl('products', 'thumb'),
                'slug'       => $product->slug,
                'quantity'   => $quantity,
            ];
        }

        session([self::KEY => $cart]);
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

    public function subtotal(): float
    {
        return $this->all()->sum(fn($item) => $item['price'] * $item['quantity']);
    }

    public function count(): int
    {
        return $this->all()->sum(fn($item) => $item['quantity']);
    }
}
