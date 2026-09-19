<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Services\AnalyticsService;
use App\Services\CartService;
use App\Models\Coupon;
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
        $this->couponError   = null;
        $this->couponSuccess = null;

        $coupon = Coupon::where('code', strtoupper($this->couponCode))->first();

        if (! $coupon) {
            $this->couponError = 'Invalid coupon code.';
            return;
        }

        $subtotal = app(CartService::class)->subtotal();

        if (! $coupon->isValid($subtotal)) {
            $this->couponError = 'This coupon is expired or minimum spend not met.';
            return;
        }

        $this->discount      = $coupon->calculateDiscount($subtotal);
        $this->appliedCoupon = $coupon->code;
        $this->couponSuccess = "Coupon applied! You saved ৳" . number_format($this->discount, 2);
    }

    public function removeCoupon(): void
    {
        $this->discount      = 0;
        $this->appliedCoupon = null;
        $this->couponCode    = '';
        $this->couponSuccess = null;
    }

    public function render()
    {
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
