<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Services\CartService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Coupon;
use App\Models\ShippingZone;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\Notification;
use App\Services\FraudCheckService;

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

    // --- Shipping zone ---
    public ?int  $selectedZoneId   = null;
    public float $weightKg         = 1.0;
    public float $shippingCharge   = 0;
    // Field visibility/required from admin settings
    public bool $fieldEmailVisible    = true;
    public bool $fieldEmailRequired   = true;
    public bool $fieldPhoneVisible    = true;
    public bool $fieldPhoneRequired   = true;
    public bool $fieldAddressVisible  = true;
    public bool $fieldAddressRequired = true;
    public bool $fieldCityVisible     = true;
    public bool $fieldCityRequired    = true;
    public bool $fieldPostalVisible   = true;
    public bool $fieldPostalRequired  = false;
    public bool $fieldNotesVisible    = true;
    public bool $fieldWeightVisible   = true;
    public bool $fieldWeightRequired  = false;
    public bool $fieldZoneVisible     = true;
    public bool $fieldZoneRequired    = true;

    // ---------------------------------------------------------------

    private function loadFieldSettings(): void
    {
        $map = [
            'fieldEmailVisible'    => 'checkout_email_visible',
            'fieldEmailRequired'   => 'checkout_email_required',
            'fieldPhoneVisible'    => 'checkout_phone_visible',
            'fieldPhoneRequired'   => 'checkout_phone_required',
            'fieldAddressVisible'  => 'checkout_address_visible',
            'fieldAddressRequired' => 'checkout_address_required',
            'fieldCityVisible'     => 'checkout_city_visible',
            'fieldCityRequired'    => 'checkout_city_required',
            'fieldPostalVisible'   => 'checkout_postal_visible',
            'fieldPostalRequired'  => 'checkout_postal_required',
            'fieldNotesVisible'    => 'checkout_notes_visible',
            'fieldWeightVisible'   => 'checkout_weight_visible',
            'fieldWeightRequired'  => 'checkout_weight_required',
            'fieldZoneVisible'     => 'checkout_zone_visible',
            'fieldZoneRequired'    => 'checkout_zone_required',
        ];
        foreach ($map as $prop => $key) {
            $this->$prop = (bool)(int) \App\Models\Setting::get($key, $this->$prop ? '1' : '0');
        }
    }
    public function mount(): void
    {
        if (auth()->check()) {
            $this->customer_name  = auth()->user()->name;
            $this->customer_email = auth()->user()->email;
        }
        // Load checkout field settings once
        $this->loadFieldSettings();

        if (app(CartService::class)->count() === 0) {
            redirect()->route('cart');
        }

        // Pre-select the first active zone
        $firstZone = ShippingZone::active()->first();
        if ($firstZone) {
            $this->selectedZoneId = $firstZone->id;
            $this->recalculateShipping();
        }
    }

    // ---------------------------------------------------------------
    // Reactive recalculation when zone or weight changes
    // ---------------------------------------------------------------

    public function updatedSelectedZoneId(): void
    {
        $this->recalculateShipping();
    }

    public function updatedWeightKg(): void
    {
        $this->recalculateShipping();
    }

    private function recalculateShipping(): void
    {
        if (! $this->selectedZoneId) {
            $this->shippingCharge = 0;
            return;
        }

        $zone = ShippingZone::find($this->selectedZoneId);
        if (! $zone) {
            $this->shippingCharge = 0;
            return;
        }

        $subtotal             = app(CartService::class)->subtotal();
        $this->shippingCharge = $zone->calculateCharge($subtotal, max(0, (float) $this->weightKg));
    }

    // ---------------------------------------------------------------
    // Coupon
    // ---------------------------------------------------------------

    public function applyCoupon(): void
    {
        $this->couponError = null;
        $coupon   = Coupon::where('code', strtoupper($this->coupon_code))->first();
        $subtotal = app(CartService::class)->subtotal();

        if (! $coupon || ! $coupon->isValid($subtotal)) {
            $this->couponError = 'Invalid or expired coupon.';
            $this->discount    = 0;
            return;
        }

        $this->discount = $coupon->calculateDiscount($subtotal);

        // Shipping might become free after coupon changes effective subtotal
        $this->recalculateShipping();
    }

    // ---------------------------------------------------------------
    // Place order
    // ---------------------------------------------------------------

    public function placeOrder(): void
    {
        $rules = [
        'customer_name' => 'required|string|max:255',
        'payment_method' => 'required|in:cod,bkash,nagad,card',
    ];

    if ($this->fieldEmailVisible && $this->fieldEmailRequired)
        $rules['customer_email'] = 'required|email';
    elseif ($this->fieldEmailVisible)
        $rules['customer_email'] = 'nullable|email';

    if ($this->fieldPhoneVisible && $this->fieldPhoneRequired)
        $rules['customer_phone'] = 'required|string|max:20';
    elseif ($this->fieldPhoneVisible)
        $rules['customer_phone'] = 'nullable|string|max:20';

    if ($this->fieldAddressVisible && $this->fieldAddressRequired)
        $rules['shipping_address'] = 'required|string|max:500';
    elseif ($this->fieldAddressVisible)
        $rules['shipping_address'] = 'nullable|string|max:500';

    if ($this->fieldCityVisible && $this->fieldCityRequired)
        $rules['city'] = 'required|string|max:100';
    elseif ($this->fieldCityVisible)
        $rules['city'] = 'nullable|string|max:100';

    if ($this->fieldZoneVisible && $this->fieldZoneRequired)
        $rules['selectedZoneId'] = 'required|exists:shipping_zones,id';
    elseif ($this->fieldZoneVisible)
        $rules['selectedZoneId'] = 'nullable|exists:shipping_zones,id';

    if ($this->fieldWeightVisible && $this->fieldWeightRequired)
        $rules['weightKg'] = 'required|numeric|min:0';
    elseif ($this->fieldWeightVisible)
        $rules['weightKg'] = 'nullable|numeric|min:0';

    $this->validate($rules);

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal - $this->discount + $this->shippingCharge);

        $order = Order::create([
            'user_id'          => auth()->id(),
            'fb_event_id'      => (string) Str::uuid(),
            'customer_name'    => $this->customer_name,
            'customer_email'   => $this->customer_email,
            'customer_phone'   => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'city'             => $this->city,
            'postal_code'      => $this->postal_code,
            'shipping_zone_id' => $this->selectedZoneId,
            'weight_kg'        => $this->weightKg,
            'subtotal'         => $subtotal,
            'shipping_cost'    => $this->shippingCharge,
            'total'            => $total,
            'payment_method'   => $this->payment_method,
            'notes'            => $this->notes,
            'status'           => 'pending',
            'payment_status'   => $this->payment_method === 'cod' ? 'unpaid' : 'paid',
        ]);
        // ── Fraud check (non-blocking) ──────────────────────────────────────
        try {
            $fraud = app(FraudCheckService::class)->check($this->customer_phone);
            $order->update([
                'fraud_status'     => $fraud['status'],
                'fraud_score'      => $fraud['score'],
                'fraud_data'       => $fraud['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Fraud check failure must never block order placement
            \Illuminate\Support\Facades\Log::warning('Fraud check skipped: ' . $e->getMessage());
        }
        // ────────────────────────────────────────────────────────────────────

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

        // Email the customer
        Notification::route('mail', $order->customer_email)
            ->notify(new OrderPlacedNotification($order));

        // Log status history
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

        session()->put('guest_order_id', $order->id);

        redirect()->route('order.success', $order);
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal - $this->discount + $this->shippingCharge);
        $zones    = ShippingZone::active()->get();

        $seo = \App\Services\SeoService::forPage(
            title: 'Checkout',
            noindex: true
        );

        return view('livewire.shop.checkout', compact('cart', 'subtotal', 'total', 'zones'))
            ->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
