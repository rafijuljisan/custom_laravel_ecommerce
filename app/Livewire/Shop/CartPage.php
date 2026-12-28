<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Services\CouponService;
use App\Models\Setting;
use Illuminate\Support\Str;

#[Title('Your Cart')]
class CartPage extends Component
{
    public string $couponCode = '';
    public ?string $couponError = null;
    public ?string $couponSuccess = null;
    public float $discount = 0;
    public ?string $appliedCoupon = null;

    /**
     * Shared with the browser's window.trackEvent('view_cart', ..., eventId)
     * call in cart-page.blade.php so Meta dedupes the server (CAPI) and
     * pixel view_cart events into one, instead of double-counting.
     */
    public string $viewCartEventId;

    public function mount(): void
    {
        $this->viewCartEventId = (string) Str::uuid();

        $cart = app(CartService::class)->all();

        if (! empty($cart)) {
            AnalyticsService::trackViewCart(
                collect($cart),
                app(CartService::class)->subtotal(),
                $this->viewCartEventId
            );
        }
    }

    public function updateQty(string $key, int $qty): void
    {
        app(CartService::class)->update($key, $qty);
        $this->dispatch('cart-updated', productId: $key, action: 'update');
    }

    public function remove(string $key): void
    {
        $item = app(CartService::class)->all()[$key] ?? null;
        app(CartService::class)->remove($key);
        $this->dispatch('cart-updated', productId: $key, action: 'remove');
    }

    public function applyCoupon(): void
    {
        $result = app(CouponService::class)->evaluate($this->couponCode, app(CartService::class)->all());

        if (! $result['ok']) {
            session()->forget(CouponService::SESSION_KEY);
            $this->refreshCoupon();
            $this->couponError = $result['error'];
            return;
        }

        session()->put(CouponService::SESSION_KEY, $result['code']);
        $this->refreshCoupon();
    }

    public function removeCoupon(): void
    {
        session()->forget(CouponService::SESSION_KEY);
        $this->couponCode  = '';
        $this->couponError = null;
        $this->refreshCoupon();
    }

    /** Keeps the discount correct after any cart change. */
    private function refreshCoupon(): void
    {
        $code = (string) session(CouponService::SESSION_KEY, '');

        $this->discount      = 0;
        $this->appliedCoupon = null;
        $this->couponSuccess = null;

        if ($code === '') {
            return;
        }

        $result = app(CouponService::class)->evaluate($code, app(CartService::class)->all());

        if (! $result['ok']) {
            $this->couponError = $result['error'];
            return;
        }

        $this->couponError   = null;
        $this->discount      = $result['discount'];
        $this->appliedCoupon = $result['code'];
        $this->couponSuccess = 'Coupon applied! You saved ৳' . number_format($this->discount, 2);
    }

    public function render()
    {
        $this->refreshCoupon();
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();

        // Only free-shipping if every item in the cart is tagged free-shipping.
        // Otherwise we don't know the real cost yet (zone/weight not chosen
        // until Checkout), so we don't add anything to the total here.
        $isFreeShipping = app(CartService::class)->allItemsFreeShipping();
        $shipping       = $isFreeShipping ? 0 : null;

        $total = max(0, $subtotal - $this->discount + ($shipping ?? 0));

        $seo = \App\Services\SeoService::forPage(
            title: 'Your Shopping Cart',
            noindex: true
        );

        $viewCartEventId = $this->viewCartEventId;

        return view('livewire.shop.cart-page', compact('cart', 'subtotal', 'shipping', 'total', 'viewCartEventId'))
            ->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
