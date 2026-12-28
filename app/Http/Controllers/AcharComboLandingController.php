<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\FacebookConversionService;
use App\Services\FraudCheckService;
use App\Services\OrderFraudGuardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Services\IncompleteOrderService;
use App\Services\CustomerResolverService;
use App\Services\OrderNotificationService;
use App\Services\CouponService;

class AcharComboLandingController extends Controller
{
    /**
     * The one product this hardcoded page is permanently tied to.
     * Price/stock/name still come live from this row — only the marketing
     * copy around it is hardcoded in the Blade view.
     */
    private const PRODUCT_SLUG = 'shutki-achar-combo';

    public function show()
    {
        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->firstOrFail();

        $zones = ShippingZone::active()->orderBy('sort_order')->get();

        // Gallery — every image uploaded in Admin → Products → Gallery.
        // Used as the social-share fallback when public/images/achar-combo/og.jpg is missing.
        $images = $product->getMedia('images')->map(fn ($m) => $m->getUrl())->values()->toArray();
        if (empty($images) && $product->getFirstMediaUrl('images')) {
            $images = [$product->getFirstMediaUrl('images')];
        }

        // Shared event_id lets the browser pixel call (in the blade view)
        // and this server-side CAPI call dedupe as ONE event in Meta.
        $viewContentEventId = (string) Str::uuid();

        FacebookConversionService::send(
            eventName: 'ViewContent',
            eventId: $viewContentEventId,
            customData: [
                'content_ids'  => [$product->id],
                'content_type' => 'product',
                'value'        => $product->effective_price,
                'currency'     => 'BDT',
            ],
        );

        return view(
            'landing.shutki-achar-combo',
            array_merge(
                compact('product', 'zones', 'images', 'viewContentEventId'),
                ['socialProof' => $product->socialProofItems()],
                $this->loadFieldSettings()
            )
        );
    }

    /**
     * Mirrors App\Livewire\Shop\Checkout::loadFieldSettings() so this
     * hardcoded landing page always reflects Admin → Settings → Checkout
     * field configuration, instead of drifting out of sync with it.
     */
    private function loadFieldSettings(): array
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
            'fieldZoneVisible'     => 'checkout_zone_visible',
            'fieldZoneRequired'    => 'checkout_zone_required',
        ];

        $defaults = [
            'fieldEmailVisible'    => true,
            'fieldEmailRequired'   => false,
            'fieldPhoneVisible'    => true,
            'fieldPhoneRequired'   => true,
            'fieldAddressVisible'  => true,
            'fieldAddressRequired' => true,
            'fieldCityVisible'     => true,
            'fieldCityRequired'    => true,
            'fieldPostalVisible'   => true,
            'fieldPostalRequired'  => false,
            'fieldNotesVisible'    => true,
            'fieldZoneVisible'     => true,
            'fieldZoneRequired'    => true,
        ];

        $out = [];
        foreach ($map as $prop => $key) {
            $out[$prop] = (bool) (int) Setting::get($key, $defaults[$prop] ? '1' : '0');
        }

        return $out;
    }

    /**
     * "Apply" button on the landing page. Only previews the discount;
     * placeOrder() evaluates the code again before charging.
     */
    public function applyCoupon(Request $request)
    {
        $validated = $request->validate([
            'coupon_code' => 'required|string|max:50',
            'quantity'    => 'required|integer|min:1|max:20',
        ]);

        // Stops coupon codes being guessed by brute force.
        $rateKey = 'coupon-check:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 15)) {
            return response()->json([
                'ok'      => false,
                'message' => 'Too many attempts. Please wait a moment and try again.',
            ], 429);
        }
        RateLimiter::hit($rateKey, 60);

        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->firstOrFail();

        $result = $this->evaluateCoupon($validated['coupon_code'], $product, (int) $validated['quantity']);

        if (! $result['ok']) {
            return response()->json(['ok' => false, 'message' => $result['error']], 422);
        }

        return response()->json([
            'ok'       => true,
            'code'     => $result['code'],
            'discount' => (float) $result['discount'],
        ]);
    }

    /** Builds a one-line cart so CouponService can evaluate this page's order. */
    private function evaluateCoupon(string $code, Product $product, int $quantity): array
    {
        $key = (string) $product->id;

        $cart = collect([
            $key => [
                'key'        => $key,
                'product_id' => $product->id,
                'name'       => $product->name,
                'variant'    => null,
                'quantity'   => $quantity,
                'price'      => $product->effective_price,
                'image'      => $product->getFirstMediaUrl('images') ?: null,
            ],
        ]);

        return app(CouponService::class)->evaluate($code, $cart);
    }

    /**
     * Lightweight debounced autosave from the plain-Blade order form.
     * Called by JS on input change; requires at least name + phone.
     */
    public function autosave(Request $request)
    {
        $name  = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));

        if (! IncompleteOrderService::isValidPhone($phone)) {
            return response()->json(['ok' => false]);
        }

        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->first();

        $unitPrice = $product?->effective_price ?? 0;
        $quantity  = max(1, (int) $request->input('quantity', 1));
        $subtotal  = $unitPrice * $quantity;

        $shippingCharge = 0;
        if ($request->filled('shipping_zone_id')) {
            $zone = ShippingZone::find($request->input('shipping_zone_id'));
            if ($zone) {
                $shippingCharge = $zone->calculateCharge($subtotal, 1.0, (bool) ($product?->is_free_shipping));
            }
        }

        $discount   = 0;
        $couponCode = trim((string) $request->input('coupon_code', ''));

        if ($product && $couponCode !== '') {
            $result   = $this->evaluateCoupon($couponCode, $product, $quantity);
            $discount = $result['ok'] ? $result['discount'] : 0;
        }

        app(IncompleteOrderService::class)->save(
            source: 'landing',
            data: [
                'name'             => $name,
                'phone'            => $phone,
                'email'            => $request->input('email'),
                'address'          => $request->input('address'),
                'city'             => $request->input('city'),
                'postal_code'      => $request->input('thana'),
                'shipping_zone_id' => $request->input('shipping_zone_id'),
                'cart_snapshot'    => $product ? [[
                    'product_id' => $product->id,
                    'name'       => $product->name,
                    'quantity'   => $quantity,
                    'price'      => $unitPrice,
                ]] : null,
                'subtotal'      => $subtotal,
                'shipping_cost' => $shippingCharge,
                'total'         => max(0, $subtotal - $discount + $shippingCharge),
            ],
            landingSlug: self::PRODUCT_SLUG,
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Server-side (CAPI) mirror of the browser AddToCart pixel event.
     * $request->event_id must match the eventID passed to fbq() client-side
     * so Meta dedupes them into one event.
     */
    public function addToCart(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|uuid',
        ]);

        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->first();

        FacebookConversionService::send(
            eventName: 'AddToCart',
            eventId: $validated['event_id'],
            customData: [
                'content_ids'  => $product ? [$product->id] : [],
                'content_type' => 'product',
                'value'        => $product?->effective_price ?? 0,
                'currency'     => 'BDT',
            ],
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Server-side (CAPI) mirror of the browser InitiateCheckout pixel event.
     * $request->event_id must match the eventID passed to fbq() client-side
     * so Meta dedupes them into a single event.
     */
    public function initiateCheckout(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|uuid',
        ]);

        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->first();

        FacebookConversionService::send(
            eventName: 'InitiateCheckout',
            eventId: $validated['event_id'],
            customData: [
                'content_ids'  => $product ? [$product->id] : [],
                'content_type' => 'product',
                'value'        => $product?->effective_price ?? 0,
                'currency'     => 'BDT',
            ],
        );

        return response()->json(['ok' => true]);
    }

    public function placeOrder(Request $request)
    {
        // ── Honeypot ─────────────────────────────────────────────────
        if (! empty($request->input('hp_website'))) {
            Log::warning('Honeypot triggered on achar combo landing page — order silently dropped.', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'redirect' => route('home'),
                'total'    => 0,
            ]);
        }

        // ── Rate limiting per IP (shared key with cart checkout) ─────
        $rateKey = 'place-order:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, (int) config('antifraud.rate_limit_attempts'))) {
            return response()->json([
                'message' => 'Too many attempts. Please wait a moment and try again.',
            ], 429);
        }
        RateLimiter::hit($rateKey, (int) config('antifraud.rate_limit_decay_seconds'));

        $fields = $this->loadFieldSettings();

        // ── Build validation rules dynamically from checkout field settings ──
        $rules = [
            'name'     => 'required|string|max:255',
            'quantity' => 'required|integer|min:1|max:20',
            'event_id' => 'required|uuid',
            'coupon_code' => 'nullable|string|max:50',
        ];

        if ($fields['fieldPhoneVisible']) {
            $rules['phone'] = $fields['fieldPhoneRequired']
                ? ['required', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()]
                : ['nullable', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()];
        }

        if ($fields['fieldEmailVisible']) {
            $rules['email'] = $fields['fieldEmailRequired'] ? 'required|email' : 'nullable|email';
        }

        if ($fields['fieldAddressVisible']) {
            $rules['address'] = $fields['fieldAddressRequired'] ? 'required|string|max:500' : 'nullable|string|max:500';
        }

        if ($fields['fieldCityVisible']) {
            $rules['city'] = $fields['fieldCityRequired'] ? 'required|string|max:100' : 'nullable|string|max:100';
        }

        if ($fields['fieldPostalVisible']) {
            $rules['thana'] = $fields['fieldPostalRequired'] ? 'required|string|max:100' : 'nullable|string|max:100';
        }

        if ($fields['fieldNotesVisible']) {
            $rules['notes'] = 'nullable|string|max:1000';
        }

        if ($fields['fieldZoneVisible']) {
            $rules['shipping_zone_id'] = $fields['fieldZoneRequired'] ? 'required|exists:shipping_zones,id' : 'nullable|exists:shipping_zones,id';
        } else {
            $rules['shipping_zone_id'] = 'nullable|exists:shipping_zones,id';
        }

        try {
            $validated = $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            app(IncompleteOrderService::class)->save(
                source: 'landing',
                data: [
                    'name'             => $request->input('name', ''),
                    'phone'            => $request->input('phone', ''),
                    'email'            => $request->input('email'),
                    'address'          => $request->input('address'),
                    'city'             => $request->input('city'),
                    'postal_code'      => $request->input('thana'),
                    'shipping_zone_id' => $request->input('shipping_zone_id'),
                ],
                failedReason: 'Validation failed: ' . collect($e->errors())->flatten()->first(),
                landingSlug: self::PRODUCT_SLUG,
            );
            throw $e;
        }

        // ── Layer 1: Basic gibberish validation ─────────────────────
        $guardService = app(OrderFraudGuardService::class);

        if ($nameError = $guardService->validateName($validated['name'])) {
            app(IncompleteOrderService::class)->save(
                source: 'landing',
                data: array_merge($validated, ['name' => $validated['name'], 'phone' => $validated['phone'] ?? '']),
                failedReason: 'Fraud guard (name): ' . $nameError,
                landingSlug: self::PRODUCT_SLUG,
            );
            return response()->json(['message' => $nameError], 422);
        }

        if (! empty($validated['address'] ?? null)) {
            if ($addressError = $guardService->validateAddress($validated['address'])) {
                app(IncompleteOrderService::class)->save(
                    source: 'landing',
                    data: array_merge($validated, ['name' => $validated['name'], 'phone' => $validated['phone'] ?? '']),
                    failedReason: 'Fraud guard (address): ' . $addressError,
                    landingSlug: self::PRODUCT_SLUG,
                );
                return response()->json(['message' => $addressError], 422);
            }
        }

        $product = Product::where('slug', self::PRODUCT_SLUG)
            ->where('is_active', true)
            ->firstOrFail();

        $unitPrice = $product->effective_price;
        $quantity  = $validated['quantity'];
        $subtotal  = $unitPrice * $quantity;

        // ── Dynamic shipping — same logic as ShippingZone::calculateCharge() ──
        // Single-product landing page, so "all cart items free-shipping" is
        // simply this one product's own flag.
        $shippingCharge = 0;
        if (! empty($validated['shipping_zone_id'])) {
            $zone = ShippingZone::find($validated['shipping_zone_id']);
            if ($zone) {
                $shippingCharge = $zone->calculateCharge($subtotal, 1.0, (bool) $product->is_free_shipping);
            }
        }

        // Re-check the coupon on the server; never trust a discount from the browser.
        $applied    = null;
        $couponCode = trim((string) ($validated['coupon_code'] ?? ''));

        if ($couponCode !== '') {
            $applied = $this->evaluateCoupon($couponCode, $product, (int) $quantity);

            if (! $applied['ok']) {
                return response()->json([
                    'message'      => $applied['error'],
                    'coupon_error' => true,
                ], 422);
            }
        }

        $total = max(0, $subtotal - ($applied['discount'] ?? 0) + $shippingCharge);

                // ── Repeat order protection ───────────────────────────────────
        if ($blocked = app(\App\Services\RepeatOrderGuard::class)->blockedResponse($request, $validated, [$product->id], self::PRODUCT_SLUG)) {
            return $blocked;
        }
        // ── Auto-create / merge guest customer account ─────────────────────
        if (auth()->check()) {
            $customerUserId = auth()->id();
        } else {
            $resolution = app(CustomerResolverService::class)->resolve(
                $validated['name'],
                $validated['email'] ?? null,
                $validated['phone'] ?? null,
                $request->input('customer_choice')
            );

            if ($resolution['status'] === 'conflict') {
                return response()->json([
                    'conflict'     => true,
                    'masked_email' => $resolution['conflict']['masked_email'],
                ], 409);
            }

            $customerUserId = $resolution['user']->id;
        }

        $attributes = [
            'user_id'           => $customerUserId,
            'fb_event_id'       => $validated['event_id'],
            'customer_name'     => $validated['name'],
            'customer_email'    => $validated['email'] ?? null,
            'customer_phone'    => $validated['phone'] ?? null,
            'shipping_address'  => $validated['address'] ?? null,
            'city'              => $validated['city'] ?? null,
            'postal_code'       => $validated['thana'] ?? null,
            'notes'             => $validated['notes'] ?? null,
            'shipping_zone_id'  => $validated['shipping_zone_id'] ?? null,
            'weight_kg'         => 1.0,
            'subtotal'          => $subtotal,
            'shipping_cost'     => $shippingCharge,
            'total'             => $total,
            'status'            => 'pending',
            'payment_method'    => 'cod',
            'payment_status'    => 'unpaid',
            'ip_address'        => $request->ip(),
            'device_id'         => app(\App\Services\RepeatOrderGuard::class)->deviceId(),
            'user_agent'        => $request->userAgent(),
            // Captured HERE because this is the only point in the order
            // lifecycle where these cookies/headers are still available —
            // trackPurchase() runs later from an admin's browser.
            'fbc'               => $request->cookie('_fbc'),
            'fbp'               => $request->cookie('_fbp'),
            'ttclid'            => $request->cookie('ttclid'),
            'ttp'               => $request->cookie('_ttp'),
            'landing_url'       => $request->headers->get('referer'),
            ...\App\Services\TrafficSource::fromRequest($request),
        ];

        $order = app(CouponService::class)->createOrder($attributes, $applied);

        if (! $order) {
            return response()->json([
                'message'      => 'This coupon has just been used. Please review the total and place the order again.',
                'coupon_error' => true,
            ], 422);
        }

        // ── Fraud check (non-blocking) ────────────────────────────────
        try {
            $fraud = app(FraudCheckService::class)->check($validated['phone'] ?? '');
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
                'phone'            => $validated['phone'] ?? '',
                'address'          => $validated['address'] ?? '',
                'ip'               => $request->ip(),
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

        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'quantity'     => $quantity,
            'unit_price'   => $unitPrice,
            'subtotal'     => $subtotal,
        ]);

        // NOTE: Purchase CAPI event is NOT auto-fired here — confirmed
        // manually by admin. See AnalyticsService::trackPurchase().
        $order->load('items');

        app(OrderNotificationService::class)->afterOrderPlaced($order);

        app(IncompleteOrderService::class)->markRecovered($validated['phone'] ?? null);

        session()->put('guest_order_id', $order->id);

        return response()->json([
            'redirect' => route('lp.thanks', [self::PRODUCT_SLUG, $order->id]),
            'total'    => $order->total,
        ]);
    }
}
