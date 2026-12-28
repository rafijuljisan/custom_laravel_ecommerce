<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponCard;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CouponService
{
    public const SESSION_KEY = 'coupon_code';

    /**
     * Checks a shared or single-use code against the cart.
     *
     * @return array{ok: bool, error: ?string, discount: float, code: string, coupon: ?Coupon, card: ?CouponCard}
     */
    public function evaluate(string $code, Collection $cart): array
    {
        $code   = strtoupper(trim($code));
        $card   = CouponCard::with('coupon')->where('code', $code)->first();
        $coupon = $card?->coupon;

        if ($card && ! $coupon?->isUnique()) {
            $coupon = null;
        }

        if (! $card) {
            $coupon = Coupon::where('code', $code)->where('code_mode', 'shared')->first();
        }

        $fail = fn (string $error) => [
            'ok' => false, 'error' => $error, 'discount' => 0.0,
            'code' => $code, 'coupon' => null, 'card' => null,
        ];

        if (! $coupon) {
            return $fail('Invalid coupon code.');
        }

        if ($card && $card->isUsed()) {
            return $fail('This coupon has already been used.');
        }

        // A single-use card with its own period overrides the coupon's dates (never saved).
        if ($card?->expires_at) {
            $coupon = clone $coupon;
            $coupon->starts_at  = $card->starts_at;
            $coupon->expires_at = $card->expires_at;
        }

        $status = $coupon->status();

        if ($status === 'scheduled') {
            return $fail('This coupon is valid from ' . $coupon->starts_at->format('d M Y') . '.');
        }

        if ($status !== 'active') {
            return $fail('This coupon is expired or inactive.');
        }

        $subtotal = (float) $cart->sum(fn ($item) => $item['price'] * $item['quantity']);

        if (! $coupon->isValid($subtotal)) {
            return $fail('Minimum spend of ৳' . number_format($coupon->min_spend, 2) . ' is required.');
        }

        $base = $subtotal;

        if ($coupon->scope === 'products') {
            $ids  = $coupon->products()->pluck('products.id')->all();
            $base = (float) $cart->filter(fn ($item) => in_array((int) $item['product_id'], $ids))
                ->sum(fn ($item) => $item['price'] * $item['quantity']);

            if ($base <= 0) {
                return $fail('This coupon does not apply to the products in your cart.');
            }
        }

        return [
            'ok' => true, 'error' => null, 'discount' => $coupon->calculateDiscount($base),
            'code' => $code, 'coupon' => $coupon, 'card' => $card,
        ];
    }

    /**
     * Creates the order and consumes a single-use card in one transaction.
     * Returns null when the card was used by someone else in the meantime.
     */
    public function createOrder(array $attributes, ?array $applied): ?Order
    {
        return DB::transaction(function () use ($attributes, $applied) {
            $card = null;

            if ($applied && $applied['card']) {
                $card = CouponCard::whereKey($applied['card']->id)->lockForUpdate()->first();

                if (! $card || $card->isUsed()) {
                    return null;
                }
            }

            $order = new Order($attributes);

            if ($applied) {
                $order->forceFill([
                    'coupon_id'       => $applied['coupon']->id,
                    'coupon_code'     => $applied['code'],
                    'coupon_discount' => $applied['discount'],
                ]);
            }

            $order->save();

            $card?->update(['redeemed_order_id' => $order->id, 'redeemed_at' => now()]);

            return $order;
        });
    }
}
