<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the full /cart and /checkout pages. When "Enable full Cart & Checkout
 * pages" is switched off in Admin → Settings, visitors are sent to the shop and
 * check out through the Quick Checkout drawer instead.
 */
class RequireFullCheckout
{
    public static function enabled(): bool
    {
        return (bool) (int) Setting::get('full_checkout_enabled', '1');
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::enabled()) {
            return redirect()->route('shop');
        }

        return $next($request);
    }
}
