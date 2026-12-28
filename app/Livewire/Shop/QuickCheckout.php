<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Services\CartService;
use App\Services\FraudCheckService;
use App\Services\OrderFraudGuardService;
use App\Services\FacebookConversionService;
use Illuminate\Support\Facades\RateLimiter;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Livewire\Concerns\HasCartActions;
use App\Livewire\Concerns\HasIncompleteOrderTracking;
use App\Models\Product;
use Illuminate\Support\Collection;
use App\Services\CustomerResolverService;

class QuickCheckout extends Component
{
    use HasIncompleteOrderTracking;
    use \App\Livewire\Concerns\HandlesRepeatOrders;
    use HasCartActions;

    // --- Guest customer auto-create / merge ---
    public string $customerChoice          = ''; // '', 'email', 'new'
    public ?string $conflictMaskedEmail    = null;
    public bool $showCustomerConflictModal = false;
    public bool $rateLimitHit              = false; // guards against double RateLimiter::hit() on conflict retry
    /**
     * Re-render the sidebar (cart items, subtotal, shipping) whenever
     * the cart changes anywhere on the page — Add to Cart, Buy Now,
     * or quantity changes made inside this same sidebar.
     */
    #[On('cart-updated')]
    public function refreshCart(): void
    {
        $this->recalculateShipping();

        // Every cart change (add, quantity, remove, from anywhere on the page)
        // refreshes the saved cart and totals.
        $this->saveIncompleteOrder();
    }

    // ---------------------------------------------------------------
    // Facebook Pixel / CAPI — InitiateCheckout
    // ---------------------------------------------------------------

    #[On('quick-checkout-opened')]
    public function trackInitiateCheckout(): void
    {
        if (app(CartService::class)->count() === 0) {
            return;
        }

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
            null,
            $this->customer_phone ?: null
        );
    }
    public string $customer_name    = '';
    public string $customer_phone   = '';
    public string $shipping_address = '';

    public ?int  $selectedZoneId       = null;
    public float $shippingCharge       = 0;
    public bool  $freeShippingActive   = false;
    public bool  $submitting           = false;
    public string $hp_website          = '';

    // --- Coupon ---
    public string $coupon_code  = '';
    public float  $discount     = 0;
    public ?string $couponError = null;

    /** false = cart step, true = order form step */
    public bool $showForm = false;

    public function openForm(): void
    {
        if (app(CartService::class)->count() === 0) {
            return;
        }

        // Pick up a coupon applied elsewhere (e.g. on the full checkout page)
        $this->coupon_code = (string) session(\App\Services\CouponService::SESSION_KEY, '');
        $this->couponError = null;

        $this->showForm = true;
    }

    public function backToCart(): void
    {
        $this->showForm = false;
    }

    // ---------------------------------------------------------------
    // Coupon
    // ---------------------------------------------------------------

    public function applyCoupon(): void
    {
        $this->resetErrorBag('coupon_code');

        $result = app(\App\Services\CouponService::class)->evaluate($this->coupon_code, app(CartService::class)->all());

        if (! $result['ok']) {
            session()->forget(\App\Services\CouponService::SESSION_KEY);
            $this->couponError = $result['error'];
            $this->discount    = 0;
            $this->saveIncompleteOrder();
            return;
        }

        session()->put(\App\Services\CouponService::SESSION_KEY, $result['code']);
        $this->coupon_code = $result['code'];
        $this->couponError = null;
        $this->discount    = $result['discount'];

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

        $this->discount    = $result['discount'] ?? 0;
        $this->couponError = $result['error'] ?? null;
    }

    /**
     * "You May Also Like": active, in-stock products from the same categories
     * as the items currently in the cart (primary + extra categories),
     * excluding products already in the cart.
     */
    private function recommendedProducts(Collection $cart): Collection
    {
        $cartProductIds = $cart->pluck('product_id')->filter()->unique()->values();

        if ($cartProductIds->isEmpty()) {
            return collect();
        }

        $categoryIds = Product::with('categories')
            ->whereIn('id', $cartProductIds)
            ->get()
            ->flatMap(fn ($p) => $p->categories->pluck('id')->push($p->category_id))
            ->filter()
            ->unique()
            ->values();

        if ($categoryIds->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->where('is_active', true)
            ->whereNotIn('id', $cartProductIds)
            ->where(fn ($q) => $q
                ->whereIn('category_id', $categoryIds)
                ->orWhereHas('categories', fn ($q2) => $q2->whereIn('categories.id', $categoryIds))
            )
            ->with(['category', 'images', 'variants', 'media'])
            ->latest()
            ->take(12)
            ->get()
            ->reject(fn ($p) => $p->hasVariants()
                ? $p->variants->every(fn ($v) => $v->isOutOfStock())
                : $p->isOutOfStock())
            ->take(8)
            ->values();
    }

public function mount(): void
    {
        if (auth()->check()) {
            $this->customer_name = auth()->user()->name;
        }

        $firstZone = ShippingZone::active()->first();
        if ($firstZone) {
            $this->selectedZoneId = $firstZone->id;
            $this->recalculateShipping();
        }
    }

    protected function ioSource(): string
    {
        return 'quick_checkout';
    }

    protected function ioCollectData(): array
    {
        $this->refreshCoupon();

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal - $this->discount + $this->shippingCharge);

        return [
            'address'          => $this->shipping_address,
            'shipping_zone_id' => $this->selectedZoneId,
            'cart_snapshot'    => $cart->values()->toArray(),
            'subtotal'         => $subtotal,
            'shipping_cost'    => $this->shippingCharge,
            'total'            => $total,
        ];
    }

    protected function ioTrackedProperties(): array
    {
        return ['customer_name', 'customer_phone', 'shipping_address', 'selectedZoneId'];
    }

    public function updated($propertyName): void
    {
        if ($this->selectedZoneId !== null) {
            $this->recalculateShipping();
        }

        $this->ioHandleUpdated($propertyName);
    }

    public function updatedSelectedZoneId(): void
    {
        $this->recalculateShipping();
    }

    // ---------------------------------------------------------------
    // Quantity management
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
    }

    public function updateQty(string $key, int $quantity): void
    {
        if ($quantity < 1) {
            $this->removeItem($key);
            return;
        }

        app(CartService::class)->update($key, $quantity);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
    }

    public function removeItem(string $key): void
    {
        app(CartService::class)->remove($key);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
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
        $this->shippingCharge      = $zone->calculateCharge($subtotal, 1.0, $forceFree);
    }

    public function placeQuickOrder(): void
    {
        // Re-entry guard: $submitting is set true further below once we
        // commit to creating the order. If this method is somehow invoked
        // again before that first run finishes (network retry, rapid
        // double-submit slipping past the UI's wire:loading disable, or the
        // conflict-modal buttons calling this again), bail out immediately
        // instead of creating a second Order row.
        if ($this->submitting) {
            return;
        }

        // ── Layer 6: Honeypot ────────────────────────────────────────────────
        if (! empty($this->hp_website)) {
            Log::warning('Honeypot triggered on quick checkout — order silently dropped.', [
                'ip' => request()->ip(),
            ]);
            app(CartService::class)->clear();
            $this->dispatch('cart-updated');
            $this->redirect(route('home'));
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

        try {
            $this->validate([
                'customer_name'    => 'required|string|max:255',
                'customer_phone'   => ['required', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()],
                'shipping_address' => 'required|string|max:500',
                'selectedZoneId'   => 'nullable|exists:shipping_zones,id',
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

        if ($addressError = $guardService->validateAddress($this->shipping_address)) {
            $this->saveIncompleteOrder('Fraud guard (address): ' . $addressError);
            $this->addError('shipping_address', $addressError);
            return;
        }

        if (app(CartService::class)->count() === 0) {
            $this->addError('shipping_address', 'Your cart is empty.');
            return;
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
                null,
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
                $this->addError('coupon_code', $applied['error'] . ' Please review the total and place the order again.');
                return;
            }
        }

        // Set only after all early returns, so a rejected coupon never locks the button.
        $this->submitting = true;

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
            'customer_phone'   => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'shipping_zone_id' => $this->selectedZoneId,
            'weight_kg'        => 1.0,
            'subtotal'         => $subtotal,
            'shipping_cost'    => $this->shippingCharge,
            'total'            => $total,
            'payment_method'   => 'cod',
            'status'           => 'pending',
            'payment_status'   => 'unpaid',
            'ip_address'       => request()->ip(),
            'device_id'        => app(\App\Services\RepeatOrderGuard::class)->deviceId(),
            'user_agent'       => request()->userAgent(),
            ...\App\Services\TrafficSource::fromRequest(request()),
        ];

        $order = app(\App\Services\CouponService::class)->createOrder($attributes, $applied);

        if (! $order) {
            session()->forget(\App\Services\CouponService::SESSION_KEY);
            $this->releaseRepeatOrderSlot();
            $this->submitting = false;
            $this->discount   = 0;
            $this->addError('coupon_code', 'This coupon has just been used. Please review the total and place the order again.');
            return;
        }

        // Fraud check (non-blocking)
        try {
            $fraud = app(FraudCheckService::class)->check($this->customer_phone);
            $order->update([
                'fraud_status'     => $fraud['status'],
                'fraud_score'      => $fraud['score'],
                'fraud_data'       => $fraud['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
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

        // NOTE: Purchase CAPI event is NO LONGER auto-fired here — confirmed
        // manually by admin. See AnalyticsService::trackPurchase().
        $this->releaseRepeatOrderSlot();

        $order->load('items');

        if (! empty($order->customer_email)) {
            Notification::route('mail', $order->customer_email)
                ->notify(new OrderPlacedNotification($order));
        }

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Order placed via quick checkout sidebar',
            'created_at' => now(),
        ]);

        $admins = User::where('is_admin', true)->get();
        foreach ($admins as $admin) {
            $admin->notify(new NewOrderNotification($order));
        }

        $this->markIncompleteOrderRecovered();

        $this->customerChoice = '';

        session()->forget(\App\Services\CouponService::SESSION_KEY);
        $this->coupon_code = '';
        $this->discount    = 0;

        app(CartService::class)->clear();
        $this->dispatch('cart-updated');
        $this->dispatch('quick-order-placed');

        session()->put('guest_order_id', $order->id);

        $this->redirect(route('order.success', $order));
    }

    // ---------------------------------------------------------------
    // Guest customer conflict resolution
    // ---------------------------------------------------------------

    public function chooseCustomerExistingEmail(): void
    {
        $this->customerChoice            = 'email';
        $this->showCustomerConflictModal = false;
        $this->placeQuickOrder();
    }

    public function chooseCustomerCreateNew(): void
    {
        $this->customerChoice            = 'new';
        $this->showCustomerConflictModal = false;
        $this->placeQuickOrder();
    }

    public function cancelCustomerConflict(): void
    {
        $this->showCustomerConflictModal = false;
    }

    public function render()
    {
        $this->refreshCoupon();

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal - $this->discount + $this->shippingCharge);
        $zones    = ShippingZone::active()->get();

        // Skipped on the form step so typing in the form never triggers this query
        $recommended = $this->showForm ? collect() : $this->recommendedProducts($cart);

        return view('livewire.shop.quick-checkout', compact('cart', 'subtotal', 'total', 'zones', 'recommended'));
    }
}
