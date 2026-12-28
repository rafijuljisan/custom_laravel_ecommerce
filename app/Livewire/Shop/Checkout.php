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
use App\Services\OrderFraudGuardService;
use App\Services\FacebookConversionService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Livewire\Concerns\HasIncompleteOrderTracking;
use App\Services\CustomerResolverService;

#[Title('Checkout')]
class Checkout extends Component
{
    use HasIncompleteOrderTracking;
    use \App\Livewire\Concerns\HandlesRepeatOrders;
    // Customer fields
    public string $customer_name    = '';
    public string $customer_email   = '';
    public string $customer_phone   = '';
    public string $shipping_address = '';
    public string $city             = '';
    public string $postal_code      = '';
    public string $notes            = '';
    public string $payment_method   = 'cod';
    public string $hp_website       = '';
    public string $coupon_code      = '';
    public float  $discount         = 0;
    public ?string $couponError     = null;

    // --- Shipping zone ---
    public ?int  $selectedZoneId    = null;
    public float $weightKg          = 1.0;
    public float $shippingCharge    = 0;
    public bool  $freeShippingActive = false;

    // --- Terms agreement ---
    public bool $agree_terms = true;

    // --- Guest customer auto-create / merge ---
    public string $customerChoice            = ''; // '', 'email', 'new'
    public ?string $conflictMaskedEmail      = null;
    public bool $showCustomerConflictModal   = false;
    public bool $rateLimitHit                = false; // guards against double RateLimiter::hit() on conflict retry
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

    protected function ioSource(): string
    {
        return 'checkout';
    }

    protected function ioCollectData(): array
    {
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal - $this->discount + $this->shippingCharge);

        return [
            'email'            => $this->customer_email,
            'address'          => $this->shipping_address,
            'city'             => $this->city,
            'postal_code'      => $this->postal_code,
            'shipping_zone_id' => $this->selectedZoneId,
            'cart_snapshot'    => $cart->values()->toArray(),
            'subtotal'         => $subtotal,
            'shipping_cost'    => $this->shippingCharge,
            'total'            => $total,
        ];
    }

    /**
     * Fired by Livewire whenever a `.live` bound property updates.
     * Debounced client-side (see checkout.blade.php) so this doesn't
     * fire on every keystroke.
     */
    protected function ioTrackedProperties(): array
    {
        return [
            'customer_name', 'customer_phone', 'customer_email',
            'shipping_address', 'city', 'postal_code',
            'selectedZoneId', 'weightKg',
        ];
    }

    public function updated($propertyName): void
    {
        // Make sure the saved shipping/total reflects the new zone or weight.
        if (in_array($propertyName, ['selectedZoneId', 'weightKg'], true)) {
            $this->recalculateShipping();
        }

        $this->ioHandleUpdated($propertyName);
    }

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
        $this->coupon_code = (string) session(\App\Services\CouponService::SESSION_KEY, '');

        if (app(CartService::class)->count() === 0) {
            redirect()->route('cart');
            return;
        }

        // Pre-select the first active zone
        $firstZone = ShippingZone::active()->first();
        if ($firstZone) {
            $this->selectedZoneId = $firstZone->id;
            $this->recalculateShipping();
        }

        $this->trackInitiateCheckout();
    }

    // ---------------------------------------------------------------
    // Facebook Pixel / CAPI — InitiateCheckout
    // ---------------------------------------------------------------

    private function trackInitiateCheckout(): void
    {
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $eventId  = (string) Str::uuid();

        // Client-side (fbq + GA4), handled by the layout's window.trackEvent
        $this->dispatch(
            'checkout-initiated',
            eventId: $eventId,
            value: $subtotal,
            currency: 'BDT',
            contentIds: $cart->pluck('product_id')->values()->all(),
            numItems: $cart->sum('quantity'),
        );

        // Server-side CAPI, deduped against the client event via $eventId
        FacebookConversionService::send(
            'InitiateCheckout',
            $eventId,
            [
                'value'        => $subtotal,
                'currency'     => 'BDT',
                'content_ids'  => $cart->pluck('product_id')->values()->all(),
                'content_type' => 'product',
                'num_items'    => $cart->sum('quantity'),
            ],
            $this->customer_email ?: null,
            $this->customer_phone ?: null
        );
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

        $subtotal                  = app(CartService::class)->subtotal();
        $forceFree                 = app(CartService::class)->allItemsFreeShipping();
        $this->freeShippingActive  = $forceFree;
        $this->shippingCharge      = $zone->calculateCharge($subtotal, max(0, (float) $this->weightKg), $forceFree);
    }

    // ---------------------------------------------------------------
    // Cart item management (qty +/-, remove) — mirrors QuickCheckout
    // ---------------------------------------------------------------

    public function incrementQty(string $key): void
    {
        $item = app(CartService::class)->all()->get($key);
        if (! $item) {
            return;
        }

        app(CartService::class)->update($key, $item['quantity'] + 1);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
        $this->saveIncompleteOrder();
    }

    public function decrementQty(string $key): void
    {
        $item = app(CartService::class)->all()->get($key);
        if (! $item) {
            return;
        }

        $newQty = $item['quantity'] - 1;

        if ($newQty < 1) {
            $this->removeItem($key);
            return;
        }

        app(CartService::class)->update($key, $newQty);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
        $this->saveIncompleteOrder();
    }

    public function removeItem(string $key): void
    {
        app(CartService::class)->remove($key);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
        $this->saveIncompleteOrder();

        if (app(CartService::class)->count() === 0) {
            redirect()->route('cart');
        }
    }

    // ---------------------------------------------------------------
    // Coupon
    // ---------------------------------------------------------------

    public function applyCoupon(): void
    {
        $result = app(\App\Services\CouponService::class)->evaluate($this->coupon_code, app(CartService::class)->all());

        if (! $result['ok']) {
            session()->forget(\App\Services\CouponService::SESSION_KEY);
            $this->couponError = $result['error'];
            $this->discount    = 0;
            return;
        }

        session()->put(\App\Services\CouponService::SESSION_KEY, $result['code']);
        $this->couponError = null;
        $this->discount    = $result['discount'];

        // Shipping might become free after coupon changes effective subtotal
        $this->recalculateShipping();

        $this->saveIncompleteOrder();
    }

    /** Keeps the discount correct after any cart change. */
    private function refreshCoupon(): void
    {
        $code = (string) session(\App\Services\CouponService::SESSION_KEY, '');

        if ($code === '') {
            $this->discount = 0;
            return;
        }

        $result = app(\App\Services\CouponService::class)->evaluate($code, app(CartService::class)->all());

        $this->discount    = $result['discount'];
        $this->couponError = $result['error'];
    }

    // ---------------------------------------------------------------
    // Place order
    // ---------------------------------------------------------------

    public function placeOrder(): void
    {
        // ── Layer 6: Honeypot ────────────────────────────────────────────────
        // Real users never see or fill this field. If it's filled, it's a bot.
        if (! empty($this->hp_website)) {
            Log::warning('Honeypot triggered on checkout — order silently dropped.', [
                'ip' => request()->ip(),
            ]);
            app(CartService::class)->clear();
            $this->dispatch('cart-updated');
            redirect()->route('home');
            return;
        }

        // ── Layer 7: Rate limiting per IP ───────────────────────────────────
        $rateKey = 'place-order:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, (int) config('antifraud.rate_limit_attempts'))) {
            $this->addError('customer_name', 'Too many attempts. Please wait a moment and try again.');
            return;
        }
        if (! $this->rateLimitHit) {
            RateLimiter::hit($rateKey, (int) config('antifraud.rate_limit_decay_seconds'));
            $this->rateLimitHit = true;
        }

        $rules = [
        'customer_name' => 'required|string|max:255',
        'payment_method' => 'required|in:cod,bkash,nagad,card',
    ];

    if ($this->fieldEmailVisible && $this->fieldEmailRequired)
        $rules['customer_email'] = 'required|email';
    elseif ($this->fieldEmailVisible)
        $rules['customer_email'] = 'nullable|email';

    if ($this->fieldPhoneVisible && $this->fieldPhoneRequired)
        $rules['customer_phone'] = ['required', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()];
    elseif ($this->fieldPhoneVisible)
        $rules['customer_phone'] = ['nullable', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()];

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

    $rules['agree_terms'] = 'accepted';

    try {
        $this->validate($rules, [
            'agree_terms.accepted' => 'Please agree to the Terms and Conditions to place your order.',
        ]);
    } catch (\Illuminate\Validation\ValidationException $e) {
        $this->saveIncompleteOrder('Validation failed: ' . collect($e->errors())->flatten()->first());
        throw $e;
    }

        // ── Layer 1: Basic gibberish validation (no external API) ──────────
        $guardService = app(OrderFraudGuardService::class);

        if ($nameError = $guardService->validateName($this->customer_name)) {
            $this->saveIncompleteOrder('Fraud guard (name): ' . $nameError);
            $this->addError('customer_name', $nameError);
            return;
        }

        if ($this->fieldAddressVisible && $this->shipping_address !== '') {
            if ($addressError = $guardService->validateAddress($this->shipping_address)) {
                $this->saveIncompleteOrder('Fraud guard (address): ' . $addressError);
                $this->addError('shipping_address', $addressError);
                return;
            }
        }

        // ── Repeat order protection ────────────────────────────────────────
        $productIds = app(CartService::class)->all()->pluck('product_id')->all();

        if (! $this->claimRepeatOrderSlot($this->customer_phone, $productIds)) {
            return;
        }

        // ── Auto-create / merge guest customer account ─────────────────────
        if (auth()->check()) {
            $resolvedUserId = auth()->id();
        } else {
            $resolution = app(CustomerResolverService::class)->resolve(
                $this->customer_name,
                $this->customer_email ?: null,
                $this->customer_phone ?: null,
                $this->customerChoice ?: null
            );

            if ($resolution['status'] === 'conflict') {
                $this->releaseRepeatOrderSlot();
                $this->conflictMaskedEmail       = $resolution['conflict']['masked_email'];
                $this->showCustomerConflictModal = true;
                return;
            }

            $resolvedUserId = $resolution['user']->id;
        }

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        // Re-check the coupon against the final cart before charging.
        $couponCode = (string) session(\App\Services\CouponService::SESSION_KEY, '');
        $applied    = null;

        if ($couponCode !== '') {
            $applied = app(\App\Services\CouponService::class)->evaluate($couponCode, $cart);

            if (! $applied['ok']) {
                session()->forget(\App\Services\CouponService::SESSION_KEY);
                $this->releaseRepeatOrderSlot();
                $this->discount    = 0;
                $this->couponError = $applied['error'];
                $this->addError('customer_name', $applied['error'] . ' Please review the total and place the order again.');
                return;
            }
        }

        $this->discount = $applied['discount'] ?? 0;
        $total          = max(0, $subtotal - $this->discount + $this->shippingCharge);

        $attributes = [
            'user_id'          => $resolvedUserId,
            'fb_event_id'      => (string) Str::uuid(),
            'fbc'              => request()->cookie('_fbc'),
            'fbp'              => request()->cookie('_fbp'),
            'ttclid'           => request()->cookie('ttclid'),
            'ttp'              => request()->cookie('_ttp'),
            'landing_url'      => request()->headers->get('referer', url()->current()),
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
            'ip_address'       => request()->ip(),
            'device_id'        => app(\App\Services\RepeatOrderGuard::class)->deviceId(),
            'user_agent'       => request()->userAgent(),
            ...\App\Services\TrafficSource::fromRequest(request()),
        ];

        $order = app(\App\Services\CouponService::class)->createOrder($attributes, $applied);

        if (! $order) {
            session()->forget(\App\Services\CouponService::SESSION_KEY);
            $this->releaseRepeatOrderSlot();
            $this->discount = 0;
            $this->addError('customer_name', 'This coupon has just been used. Please review the total and place the order again.');
            return;
        }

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
            Log::warning('Fraud check skipped: ' . $e->getMessage());
        }

        // ── Layers 2, 5, 10: IP limit / duplicate / blacklist (flag only) ──
        try {
           $guard = $guardService->evaluate([
                'phone'            => $this->customer_phone,
                'address'          => $this->shipping_address,
                'ip'               => request()->ip(),
                'exclude_order_id' => $order->id,
            ]);

            if ($guard['flagged']) {
                $order->update([
                    'is_flagged'   => true,
                    'flag_reasons' => $guard['reasons'],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Order fraud guard skipped: ' . $e->getMessage());
        }
        // ───────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────────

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

        // NOTE: Purchase CAPI event is NO LONGER auto-fired here.
        // Admin now manually confirms genuine orders from Admin → Orders,
        // which prevents fake/fraud orders from polluting Meta's ad
        // optimization data. See AnalyticsService::trackPurchase().
        $this->releaseRepeatOrderSlot();

        $order->load('items');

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

        $this->markIncompleteOrderRecovered();

        $this->customerChoice = '';

        session()->forget(\App\Services\CouponService::SESSION_KEY);
        app(CartService::class)->clear();
        $this->dispatch('cart-updated');

        session()->put('guest_order_id', $order->id);

        redirect()->route('order.success', $order);
    }

    // ---------------------------------------------------------------
    // Guest customer conflict resolution
    // ---------------------------------------------------------------

    public function chooseCustomerExistingEmail(): void
    {
        $this->customerChoice            = 'email';
        $this->showCustomerConflictModal = false;
        $this->placeOrder();
    }

    public function chooseCustomerCreateNew(): void
    {
        $this->customerChoice            = 'new';
        $this->showCustomerConflictModal = false;
        $this->placeOrder();
    }

    public function cancelCustomerConflict(): void
    {
        $this->showCustomerConflictModal = false;
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $this->refreshCoupon();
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
