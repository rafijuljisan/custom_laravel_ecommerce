<?php

namespace App\Http\Controllers;

use App\Models\IncompleteOrder;
use App\Services\CartService;
use App\Services\IncompleteOrderService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Last-chance save, sent with navigator.sendBeacon() when a customer leaves
 * the cart checkout or quick checkout. The cart is read from the session
 * (never from the request), so the beacon cannot spoof items or prices.
 */
class IncompleteOrderBeaconController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $phone = trim((string) $request->input('phone', ''));

        if (! IncompleteOrderService::isValidPhone($phone)) {
            return response()->noContent();
        }

        $str = function (string $key, int $max = 500) use ($request): ?string {
            $value = $request->input($key);

            return is_scalar($value) && trim((string) $value) !== ''
                ? mb_substr(trim((string) $value), 0, $max)
                : null;
        };

        $source = $request->input('source') === 'quick_checkout' ? 'quick_checkout' : 'checkout';

        $cart = app(CartService::class);

        $data = [
            'name'          => $str('name', 255) ?? '',
            'phone'         => $phone,
            'email'         => $str('email', 255),
            'address'       => $str('address'),
            'city'          => $str('city', 100),
            'postal_code'   => $str('postal_code', 100),
            'cart_snapshot' => $cart->all()->values()->toArray(),
        ];

        // Money fields are only filled when this is the first save for the
        // phone. Otherwise the Livewire saves already stored the correct
        // totals (shipping, coupon) and the beacon must not overwrite them.
        $exists = IncompleteOrder::where('phone', IncompleteOrderService::normalizePhone($phone))->exists();

        if (! $exists && $cart->count() > 0) {
            $subtotal = $cart->subtotal();

            $data['subtotal'] = $subtotal;
            $data['total']    = $subtotal;
        }

        app(IncompleteOrderService::class)->save(source: $source, data: $data);

        return response()->noContent();
    }
}
