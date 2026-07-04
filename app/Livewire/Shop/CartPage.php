<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Services\CartService;
use App\Models\Coupon;

#[Title('Your Cart')]
class CartPage extends Component
{
    public string $couponCode = '';
    public ?string $couponError = null;
    public ?string $couponSuccess = null;
    public float $discount = 0;
    public ?string $appliedCoupon = null;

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
        $shipping = $subtotal > 999 ? 0 : 60;
        $total    = max(0, $subtotal - $this->discount + $shipping);

        $seo = \App\Services\SeoService::forPage(
            title: 'Your Shopping Cart',
            noindex: true
        );

        return view('livewire.shop.cart-page', compact('cart', 'subtotal', 'shipping', 'total'))
            ->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
