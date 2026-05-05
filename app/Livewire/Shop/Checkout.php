<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Services\CartService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Coupon;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\Notification;

#[Layout('components.layouts.shop')]
#[Title('Checkout')]
class Checkout extends Component
{
    // Customer fields
    public string $customer_name    = '';
    public string $customer_email   = '';
    public string $customer_phone   = '';
    public string $shipping_address = '';
    public string $city             = '';
    public string $postal_code      = '';
    public string $notes            = '';
    public string $payment_method   = 'cod';
    public string $coupon_code      = '';
    public float  $discount         = 0;
    public ?string $couponError     = null;

    public function mount(): void
    {
        if (auth()->check()) {
            $this->customer_name  = auth()->user()->name;
            $this->customer_email = auth()->user()->email;
        }

        if (app(CartService::class)->count() === 0) {
            redirect()->route('cart');
        }
    }

    public function applyCoupon(): void
    {
        $this->couponError = null;
        $coupon = Coupon::where('code', strtoupper($this->coupon_code))->first();
        $subtotal = app(CartService::class)->subtotal();

        if (! $coupon || ! $coupon->isValid($subtotal)) {
            $this->couponError = 'Invalid or expired coupon.';
            $this->discount = 0;
            return;
        }

        $this->discount = $coupon->calculateDiscount($subtotal);
    }

    public function placeOrder(): void
    {
        $this->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_email'   => 'required|email',
            'customer_phone'   => 'required|string|max:20',
            'shipping_address' => 'required|string|max:500',
            'city'             => 'required|string|max:100',
            'payment_method'   => 'required|in:cod,bkash,nagad,card',
        ]);

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $shipping = $subtotal > 999 ? 0 : 60;
        $total    = max(0, $subtotal - $this->discount + $shipping);

        $order = Order::create([
            'user_id'          => auth()->id(),
            'customer_name'    => $this->customer_name,
            'customer_email'   => $this->customer_email,
            'customer_phone'   => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'city'             => $this->city,
            'postal_code'      => $this->postal_code,
            'subtotal'         => $subtotal,
            'shipping_cost'    => $shipping,
            'total'            => $total,
            'payment_method'   => $this->payment_method,
            'notes'            => $this->notes,
            'status'           => 'pending',
            'payment_status'   => $this->payment_method === 'cod' ? 'unpaid' : 'paid',
        ]);

        foreach ($cart as $item) {
            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $item['product_id'],
                'product_name' => $item['name'],
                'variant_name' => $item['variant'],
                'quantity'     => $item['quantity'],
                'unit_price'   => $item['price'],
                'subtotal'     => $item['price'] * $item['quantity'],
            ]);
        }
        // ✅ ADD 1 — Email the customer
        Notification::route('mail', $order->customer_email)
            ->notify(new OrderPlacedNotification($order));

        // ✅ ADD 2 — Log status history
        \App\Models\OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Order placed by customer',
            'created_at' => now(),
        ]);

        // Notify all admins
        $admins = \App\Models\User::where('is_admin', true)->get();
        foreach ($admins as $admin) {
            $admin->notify(new \App\Notifications\NewOrderNotification($order));
        }

        app(CartService::class)->clear();
        $this->dispatch('cart-updated');

        // NEW: Store order ID in session so the guest can view the success page
        session()->put('guest_order_id', $order->id);

        redirect()->route('order.success', $order);
    }

    public function render()
    {
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $shipping = $subtotal > 999 ? 0 : 60;
        $total    = max(0, $subtotal - $this->discount + $shipping);

        return view('livewire.shop.checkout', compact('cart', 'subtotal', 'shipping', 'total'));
    }
}
