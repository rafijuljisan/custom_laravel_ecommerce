<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Services\AnalyticsService;
use App\Services\FraudCheckService;
use App\Services\OrderFraudGuardService;
use App\Services\OrderNotificationService;
use App\Services\IncompleteOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Log;

class LandingController extends Controller
{
    public function show(string $slug)
    {
        $cacheKey = "landing_page:{$slug}";

        $product = Cache::remember($cacheKey, now()->addHours(6), function () use ($slug) {
            return Product::where('slug', $slug)
                ->where('is_active', true)
                ->where('has_landing_page', true)
                ->firstOrFail();
        });

        // Shared event_id lets a browser-pixel ViewContent call in
        // landing.show (wire it up there if not already present) dedupe
        // against this server-side CAPI call instead of double counting.
        $viewContentEventId = (string) Str::uuid();
        AnalyticsService::trackViewContent($product, $viewContentEventId);

        return view('landing.show', compact('product', 'viewContentEventId'));
    }

    /**
     * Server-side (CAPI) mirror of the browser InitiateCheckout pixel event.
     * Call this from landing.show's JS when the order form opens/comes into
     * view, passing the same event_id used for the client-side fbq() call so
     * Meta dedupes them into a single event.
     */
    public function initiateCheckout(Request $request, string $slug)
    {
        $validated = $request->validate([
            'event_id' => 'required|uuid',
        ]);

        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->where('has_landing_page', true)
            ->first();

        if ($product) {
            AnalyticsService::trackInitiateCheckout($product, $validated['event_id']);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Debounced autosave of the order form (and page-leave beacon).
     * Saves as soon as the phone is a complete valid mobile number.
     */
    public function autosave(Request $request, string $slug)
    {
        $phone = trim((string) $request->input('phone', ''));

        if (! IncompleteOrderService::isValidPhone($phone)) {
            return response()->json(['ok' => false]);
        }

        $product = Product::where('slug', $slug)
            ->where('is_active', true)
            ->where('has_landing_page', true)
            ->first();

        if (! $product) {
            return response()->json(['ok' => false], 404);
        }

        $quantity  = min(20, max(1, (int) $request->input('quantity', 1)));
        $unitPrice = (float) $product->effective_price;
        $subtotal  = $unitPrice * $quantity;

        app(IncompleteOrderService::class)->save(
            source: 'landing',
            data: [
                'name'          => (string) $request->input('name', ''),
                'phone'         => $phone,
                'email'         => $request->input('email'),
                'address'       => $request->input('address'),
                'city'          => $request->input('city'),
                'postal_code'   => $request->input('thana'),
                'cart_snapshot' => [[
                    'product_id' => $product->id,
                    'name'       => $product->name,
                    'quantity'   => $quantity,
                    'price'      => $unitPrice,
                ]],
                'subtotal'      => $subtotal,
                'shipping_cost' => 0,
                'total'         => $subtotal,
            ],
            landingSlug: $slug,
        );

        return response()->json(['ok' => true]);
    }

    public function placeOrder(Request $request, string $slug)
    {
        // ── Honeypot ─────────────────────────────────────────────────────
        // The landing page form does not render a visible honeypot field yet.
        // This silently accepts a 'hp_website' key if you add one later, so
        // both entry points share identical bot-drop behavior.
        if (! empty($request->input('hp_website'))) {
            Log::warning('Honeypot triggered on landing page checkout — order silently dropped.', [
                'ip'   => $request->ip(),
                'slug' => $slug,
            ]);

            return response()->json([
                'redirect' => route('home'),
                'total'    => 0,
            ]);
        }

        // ── Rate limiting per IP (shared key with cart checkout) ────────
        $rateKey = 'place-order:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, (int) config('antifraud.rate_limit_attempts'))) {
            return response()->json([
                'message' => 'Too many attempts. Please wait a moment and try again.',
            ], 429);
        }
        RateLimiter::hit($rateKey, (int) config('antifraud.rate_limit_decay_seconds'));

        // ── Field visibility/required settings — same toggles as Checkout.php ──
        $emailRequired = (bool)(int) Setting::get('checkout_email_visible', '1')
            && (bool)(int) Setting::get('checkout_email_required', '1');
        $cityVisible   = (bool)(int) Setting::get('checkout_city_visible', '1');
        $cityRequired  = $cityVisible && (bool)(int) Setting::get('checkout_city_required', '1');

        $rules = [
            'name'     => 'required|string|max:255',
            'phone'    => ['required', 'string', 'max:20', new \App\Rules\ValidBangladeshiPhone()],
            'address'  => 'required|string|max:500',
            'quantity' => 'required|integer|min:1',
            'event_id' => 'required|uuid',
            'email'    => $emailRequired ? 'required|email|max:255' : 'nullable|email|max:255',
            'city'     => $cityRequired ? 'required|string|max:100' : 'nullable|string|max:100',
            'thana'    => 'nullable|string|max:100',
            'notes'    => 'nullable|string|max:1000',
        ];

        try {
            $validated = $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            app(IncompleteOrderService::class)->save(
                source: 'landing',
                data: [
                    'name'        => (string) $request->input('name', ''),
                    'phone'       => (string) $request->input('phone', ''),
                    'email'       => $request->input('email'),
                    'address'     => $request->input('address'),
                    'city'        => $request->input('city'),
                    'postal_code' => $request->input('thana'),
                ],
                failedReason: 'Validation failed: ' . collect($e->errors())->flatten()->first(),
                landingSlug: $slug,
            );
            throw $e;
        }

        // ── Layer 1: Basic gibberish validation (no external API) ──────
        $guardService = app(OrderFraudGuardService::class);

        if ($nameError = $guardService->validateName($validated['name'])) {
            return response()->json(['message' => $nameError], 422);
        }

        if ($addressError = $guardService->validateAddress($validated['address'])) {
            return response()->json(['message' => $addressError], 422);
        }

        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $subtotal = $product->effective_price * $validated['quantity'];

        // ── Repeat order protection ───────────────────────────────────
        if ($blocked = app(\App\Services\RepeatOrderGuard::class)->blockedResponse($request, $validated, [$product->id], $slug)) {
            return $blocked;
        }

        $order = Order::create([
            'fb_event_id'       => $validated['event_id'],
            'customer_name'     => $validated['name'],
            'customer_email'    => $validated['email'] ?? null,
            'customer_phone'    => $validated['phone'],
            'shipping_address'  => $validated['address'],
            'city'              => $validated['city'] ?? null,
            'postal_code'       => $validated['thana'] ?? null,
            'notes'             => $validated['notes'] ?? null,
            'subtotal'          => $subtotal,
            'total'             => $subtotal,
            'status'            => 'pending',
            'payment_method'    => 'cod',
            'payment_status'    => 'unpaid',
            'ip_address'        => $request->ip(),
            'device_id'         => app(\App\Services\RepeatOrderGuard::class)->deviceId(),
            'user_agent'        => $request->userAgent(),
            'fbc'               => $request->cookie('_fbc'),
            'fbp'               => $request->cookie('_fbp'),
            'ttclid'            => $request->cookie('ttclid'),
            'ttp'               => $request->cookie('_ttp'),
            'landing_url'       => $request->headers->get('referer'),
            ...\App\Services\TrafficSource::fromRequest($request),
        ]);

        // ── Fraud check (non-blocking) ──────────────────────────────────
        try {
            $fraud = app(FraudCheckService::class)->check($validated['phone']);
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
                'phone'            => $validated['phone'],
                'address'          => $validated['address'],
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
            'quantity'     => $validated['quantity'],
            'unit_price'   => $product->effective_price,
            'subtotal'     => $order->total,
        ]);

        // NOTE: Purchase CAPI event is NO LONGER auto-fired here — admin now
        // manually confirms genuine orders from Admin → Orders, which
        // prevents fake/fraudulent orders from polluting Meta's ad
        // optimization data. Matches Checkout.php and
        // CollagenLandingController. See AnalyticsService::trackPurchase().
        $order->load('items');

        app(OrderNotificationService::class)->afterOrderPlaced($order);

        app(IncompleteOrderService::class)->markRecovered($validated['phone']);

        session()->put('guest_order_id', $order->id);

        return response()->json([
            'redirect' => route('lp.thanks', [$slug, $order->id]),
            'total'    => $order->total,
        ]);
    }

    public function thankYou(string $slug, Order $order)
    {
        if (session('guest_order_id') !== $order->id && (!auth()->check() || $order->user_id !== auth()->id())) {
            abort(403);
        }

        return view('landing.thank-you', compact('order'));
    }
}
