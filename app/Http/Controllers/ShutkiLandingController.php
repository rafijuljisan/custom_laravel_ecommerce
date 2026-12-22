<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\CustomerResolverService;
use App\Services\FacebookConversionService;
use App\Services\FraudCheckService;
use App\Services\IncompleteOrderService;
use App\Services\OrderFraudGuardService;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ShutkiLandingController extends Controller
{
    /** Used as the incomplete-order "landing slug" so admins can filter by page. */
    private const LANDING_SLUG = 'shutki-combo';

    /**
     * The three products this page sells, in display order.
     * slug => short Bangla display name. Prices, variants, stock, free-shipping
     * flag and images all come LIVE from the database (Admin → Products).
     */
    private const PRODUCTS = [
        'premium-churi-shutki'     => 'ছুরি শুঁটকি',
        'premium-loitta-shutki'    => 'লইট্টা শুঁটকি',
        'premium-rupchanda-shutki' => 'রূপচাঁদা শুঁটকি',
    ];

    private const MAX_QTY_PER_LINE = 20;

    // ─────────────────────────────────────────────────────────────────────────
    // Page
    // ─────────────────────────────────────────────────────────────────────────

    public function show()
    {
        $products = $this->loadProducts();

        $catalog = $products
            ->map(fn (Product $p) => $this->presentProduct($p))
            ->filter(fn (array $p) => ! empty($p['variants']))
            ->values()
            ->all();

        abort_if(empty($catalog), 404);

        $zones = ShippingZone::active()->orderBy('sort_order')->get();

        $minPrice = collect($catalog)
            ->flatMap(fn (array $p) => collect($p['variants'])->pluck('price'))
            ->min();

        // Shared event_id: browser pixel (blade) + this CAPI call dedupe in Meta.
        $viewContentEventId = (string) Str::uuid();

        FacebookConversionService::send(
            eventName: 'ViewContent',
            eventId: $viewContentEventId,
            customData: [
                'content_ids'  => collect($catalog)->pluck('id')->all(),
                'content_type' => 'product',
                'value'        => $minPrice,
                'currency'     => 'BDT',
            ],
        );

        return view(
            'landing.shutki-combo',
            array_merge(
                compact('catalog', 'zones', 'minPrice', 'viewContentEventId'),
                $this->loadFieldSettings()
            )
        );
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Tracking + autosave endpoints
    // ─────────────────────────────────────────────────────────────────────────

    /** Server-side (CAPI) mirror of the browser AddToCart event. */
    public function addToCart(Request $request)
    {
        $validated = $request->validate([
            'event_id'   => 'required|uuid',
            'variant_id' => 'nullable|integer',
        ]);

        $cart = $this->resolveCart(
            ! empty($validated['variant_id'])
                ? [['variant_id' => $validated['variant_id'], 'quantity' => 1]]
                : []
        );

        FacebookConversionService::send(
            eventName: 'AddToCart',
            eventId: $validated['event_id'],
            customData: $this->trackingData($cart),
        );

        return response()->json(['ok' => true]);
    }

    /** Server-side (CAPI) mirror of the browser InitiateCheckout event. */
    public function initiateCheckout(Request $request)
    {
        $validated = $request->validate([
            'event_id' => 'required|uuid',
            'cart'     => 'nullable|array|max:10',
        ]);

        $cart = $this->resolveCart($validated['cart'] ?? []);

        FacebookConversionService::send(
            eventName: 'InitiateCheckout',
            eventId: $validated['event_id'],
            customData: $this->trackingData($cart),
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Delivery charge for every active zone, for the current cart.
     * Uses ShippingZone::calculateCharge() so the page shows exactly what
     * placeOrder() will charge (weight comes from the chosen variants).
     */
    public function shippingQuote(Request $request)
    {
        $validated = $request->validate([
            'cart' => 'nullable|array|max:10',
        ]);

        $cart   = $this->resolveCart($validated['cart'] ?? []);
        $quotes = [];

        if (! empty($cart['lines'])) {
            foreach (ShippingZone::active()->orderBy('sort_order')->get() as $zone) {
                $quotes[$zone->id] = (float) $zone->calculateCharge(
                    $cart['subtotal'],
                    $cart['weight_kg'],
                    $cart['all_free']
                );
            }
        }

        return response()->json([
            'quotes'    => $quotes,
            'weight_kg' => round($cart['weight_kg'], 2),
            'all_free'  => $cart['all_free'],
        ]);
    }

    /** Debounced autosave of a partially filled form (needs name + phone). */
    public function autosave(Request $request)
    {
        $name  = trim((string) $request->input('name', ''));
        $phone = trim((string) $request->input('phone', ''));

        if (! IncompleteOrderService::isValidPhone($phone)) {
            return response()->json(['ok' => false]);
        }

        $rawCart = $request->input('cart', []);
        $cart    = $this->resolveCart(is_array($rawCart) ? $rawCart : []);

        app(IncompleteOrderService::class)->save(
            source: 'landing',
            data: $this->incompleteData($request->all(), $cart),
            landingSlug: self::LANDING_SLUG,
        );

        return response()->json(['ok' => true]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Place order
    // ─────────────────────────────────────────────────────────────────────────

    public function placeOrder(Request $request)
    {
        // ── Honeypot ─────────────────────────────────────────────────────────
        if (! empty($request->input('hp_website'))) {
            Log::warning('Honeypot triggered on shutki landing page — order silently dropped.', [
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'redirect' => route('home'),
                'total'    => 0,
            ]);
        }

        // ── Rate limiting per IP (shared key with cart checkout) ─────────────
        $rateKey = 'place-order:' . $request->ip();
        if (RateLimiter::tooManyAttempts($rateKey, (int) config('antifraud.rate_limit_attempts'))) {
            return response()->json([
                'message' => 'অনেকবার চেষ্টা হয়েছে। একটু অপেক্ষা করে আবার চেষ্টা করুন।',
            ], 429);
        }
        RateLimiter::hit($rateKey, (int) config('antifraud.rate_limit_decay_seconds'));

        $fields = $this->loadFieldSettings();

        // ── Validation rules built from Admin → Settings → Checkout ──────────
        $rules = [
            'name'                => 'required|string|max:255',
            'event_id'            => 'required|uuid',
            'cart'                => 'required|array|min:1|max:10',
            'cart.*.variant_id'   => 'required|integer',
            'cart.*.quantity'     => 'required|integer|min:1|max:' . self::MAX_QTY_PER_LINE,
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
            $rules['shipping_zone_id'] = $fields['fieldZoneRequired']
                ? 'required|exists:shipping_zones,id'
                : 'nullable|exists:shipping_zones,id';
        } else {
            $rules['shipping_zone_id'] = 'nullable|exists:shipping_zones,id';
        }

        try {
            $validated = $request->validate($rules, $this->validationMessages());
        } catch (\Illuminate\Validation\ValidationException $e) {
            $rawCart = $request->input('cart', []);
            $cart    = $this->resolveCart(is_array($rawCart) ? $rawCart : []);

            app(IncompleteOrderService::class)->save(
                source: 'landing',
                data: $this->incompleteData($request->all(), $cart),
                failedReason: 'Validation failed: ' . collect($e->errors())->flatten()->first(),
                landingSlug: self::LANDING_SLUG,
            );
            throw $e;
        }

        // ── Layer 1: basic gibberish validation ──────────────────────────────
        $guardService = app(OrderFraudGuardService::class);

        if ($nameError = $guardService->validateName($validated['name'])) {
            $this->saveIncompleteFromValidated($validated, 'Fraud guard (name): ' . $nameError);
            return response()->json(['message' => $nameError], 422);
        }

        if (! empty($validated['address'] ?? null)) {
            if ($addressError = $guardService->validateAddress($validated['address'])) {
                $this->saveIncompleteFromValidated($validated, 'Fraud guard (address): ' . $addressError);
                return response()->json(['message' => $addressError], 422);
            }
        }

        // ── Build the cart from the DB — never trust prices sent by the browser ──
        $cart = $this->resolveCart($validated['cart']);

        if (empty($cart['lines'])) {
            return response()->json(['message' => 'আপনার কার্ট খালি। অনুগ্রহ করে পছন্দের শুঁটকি বেছে নিন।'], 422);
        }

        if ($cart['error']) {
            return response()->json(['message' => $cart['error']], 422);
        }

        $subtotal       = $cart['subtotal'];
        $shippingCharge = $this->shippingFor($validated['shipping_zone_id'] ?? null, $cart);
        $total          = max(0, $subtotal + $shippingCharge);
        // ── Repeat order protection ───────────────────────────────────
        $productIds = collect($cart['lines'])->pluck('product_id')->unique()->values()->all();

        if ($blocked = app(\App\Services\RepeatOrderGuard::class)->blockedResponse($request, $validated, $productIds, self::LANDING_SLUG)) {
            return $blocked;
        }
        // ── Auto-create / merge guest customer account ───────────────────────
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

        $order = Order::create([
            'user_id'          => $customerUserId,
            'fb_event_id'      => $validated['event_id'],
            'customer_name'    => $validated['name'],
            'customer_email'   => $validated['email'] ?? null,
            'customer_phone'   => $validated['phone'] ?? null,
            'shipping_address' => $validated['address'] ?? null,
            'city'             => $validated['city'] ?? null,
            'postal_code'      => $validated['thana'] ?? null,
            'notes'            => $validated['notes'] ?? null,
            'shipping_zone_id' => $validated['shipping_zone_id'] ?? null,
            'weight_kg'        => round($cart['weight_kg'], 2),
            'subtotal'         => $subtotal,
            'shipping_cost'    => $shippingCharge,
            'total'            => $total,
            'status'           => 'pending',
            'payment_method'   => 'cod',
            'payment_status'   => 'unpaid',
            'ip_address'       => $request->ip(),
            'device_id'        => app(\App\Services\RepeatOrderGuard::class)->deviceId(),
            'user_agent'       => $request->userAgent(),
            // Captured here: this is the only moment these cookies/headers
            // exist. Purchase CAPI runs later from an admin browser.
            'fbc'              => $request->cookie('_fbc'),
            'fbp'              => $request->cookie('_fbp'),
            'ttclid'           => $request->cookie('ttclid'),
            'ttp'              => $request->cookie('_ttp'),
            'landing_url'      => $request->headers->get('referer'),
            ...\App\Services\TrafficSource::fromRequest($request),
        ]);

        // ── Fraud check (non-blocking) ───────────────────────────────────────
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

        // ── Layers 2, 5, 10: IP limit / duplicate / blacklist (flag only) ────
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

        foreach ($cart['lines'] as $line) {
            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $line['product_id'],
                'product_name' => $line['product_name'],
                'variant_name' => $line['variant_label'],
                'quantity'     => $line['quantity'],
                'unit_price'   => $line['price'],
                'subtotal'     => $line['line_total'],
            ]);
        }

        // NOTE: Purchase CAPI is NOT auto-fired here — confirmed manually by
        // admin. See AnalyticsService::trackPurchase().
        $order->load('items');

        app(OrderNotificationService::class)->afterOrderPlaced($order);

        app(IncompleteOrderService::class)->markRecovered($validated['phone'] ?? null);

        session()->put('guest_order_id', $order->id);

        return response()->json([
            'redirect' => route('order.success', $order->id),
            'total'    => $order->total,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Catalog + cart helpers
    // ─────────────────────────────────────────────────────────────────────────

    /** Active shutki products with their variants, in display order. */
    private function loadProducts(): Collection
    {
        $order = array_flip(array_keys(self::PRODUCTS));

        return Product::whereIn('slug', array_keys(self::PRODUCTS))
            ->where('is_active', true)
            ->with('variants')
            ->get()
            ->sortBy(fn (Product $p) => $order[$p->slug] ?? 99)
            ->values();
    }

    /** Shape one product for the Blade view + the page's JavaScript. */
    private function presentProduct(Product $product): array
    {
        $variants = $product->variants
            ->map(function (ProductVariant $variant) use ($product) {
                // Avoid a lazy query per variant: effective_price reads $variant->product.
                $variant->setRelation('product', $product);

                $weightKg = $this->variantWeightKg($variant, $product);

                return [
                    'id'           => $variant->id,
                    'label'        => $variant->variant_title ?: $variant->attribute_value,
                    'weight_kg'    => $weightKg,
                    'weight_label' => $this->weightLabel($weightKg),
                    'price'        => (float) $variant->effective_price,
                    'in_stock'     => $variant->isInStock(),
                    'saving'       => 0,
                ];
            })
            ->filter(fn (array $v) => $v['price'] > 0)
            ->sortBy('weight_kg')
            ->values()
            ->all();

        // "Buy the bigger pack and save": compare each pack against the
        // smallest pack's per-kg rate.
        if (count($variants) > 1 && $variants[0]['weight_kg'] > 0) {
            $perKg = $variants[0]['price'] / $variants[0]['weight_kg'];
            foreach ($variants as $i => $variant) {
                if ($i === 0) {
                    continue;
                }
                $saving = round($perKg * $variant['weight_kg'] - $variant['price']);
                $variants[$i]['saving'] = $saving > 0 ? (int) $saving : 0;
            }
        }

        $images = $product->getMedia('images')
            ->sortByDesc(fn ($m) => $m->getCustomProperty('is_primary', false) ? 1 : 0)
            ->values()
            ->map(fn ($m) => $m->hasGeneratedConversion('card') ? $m->getUrl('card') : $m->getUrl())
            ->take(5)
            ->all();

        return [
            'id'               => $product->id,
            'slug'             => $product->slug,
            'display_name'     => self::PRODUCTS[$product->slug] ?? $product->name,
            'is_free_shipping' => (bool) $product->is_free_shipping,
            'images'           => $images,
            'variants'         => $variants,
        ];
    }

    /** Parse "500gm" / "1kg" / "১ কেজি" into kilograms. Falls back to product weight, then 1 kg. */
    private function variantWeightKg(ProductVariant $variant, Product $product): float
    {
        foreach ([$variant->attribute_value, $variant->variant_title] as $text) {
            $text = mb_strtolower(trim((string) $text));

            if (preg_match('/(\d+(?:\.\d+)?)\s*(kg|কেজি|gm|gram|g|গ্রাম)/u', $text, $m)) {
                $number = (float) $m[1];
                return in_array($m[2], ['kg', 'কেজি'], true) ? $number : $number / 1000;
            }
        }

        return $product->weight_grams ? $product->weight_grams / 1000 : 1.0;
    }

    /** 0.5 → "৫০০ গ্রাম", 1 → "১ কেজি", 1.5 → "১.৫ কেজি". */
    private function weightLabel(float $kg): string
    {
        $digits = ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪',
                   '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'];

        if ($kg < 1) {
            return strtr((string) (int) round($kg * 1000), $digits) . ' গ্রাম';
        }

        $text = rtrim(rtrim(number_format($kg, 2, '.', ''), '0'), '.');

        return strtr($text, $digits) . ' কেজি';
    }

    /**
     * Turn the browser's [{variant_id, quantity}] into trusted, priced lines.
     * Prices, names, stock and free-shipping flags are always read from the DB.
     *
     * @return array{lines: array, subtotal: float, weight_kg: float, all_free: bool, error: ?string}
     */
    private function resolveCart(array $rawCart): array
    {
        $result = [
            'lines'     => [],
            'subtotal'  => 0.0,
            'weight_kg' => 0.0,
            'all_free'  => false,
            'error'     => null,
        ];

        $wanted = [];
        foreach ($rawCart as $row) {
            if (! is_array($row)) {
                continue;
            }

            $variantId = (int) ($row['variant_id'] ?? 0);
            $quantity  = (int) ($row['quantity'] ?? 0);

            if ($variantId <= 0 || $quantity <= 0) {
                continue;
            }

            $wanted[$variantId] = min(self::MAX_QTY_PER_LINE, ($wanted[$variantId] ?? 0) + $quantity);
        }

        if (empty($wanted)) {
            return $result;
        }

        foreach ($this->loadProducts() as $product) {
            foreach ($product->variants as $variant) {
                if (! isset($wanted[$variant->id])) {
                    continue;
                }

                $variant->setRelation('product', $product);

                $quantity = $wanted[$variant->id];
                $price    = (float) $variant->effective_price;
                $label    = $variant->variant_title ?: $variant->attribute_value;

                if ($price <= 0) {
                    continue;
                }

                if ($variant->track_stock && $variant->stock_quantity < $quantity) {
                    $result['error'] = (self::PRODUCTS[$product->slug] ?? $product->name)
                        . ' (' . $label . ') পর্যাপ্ত স্টকে নেই। পরিমাণ কমিয়ে আবার চেষ্টা করুন।';
                }

                $weightKg  = $this->variantWeightKg($variant, $product);
                $lineTotal = $price * $quantity;

                $result['lines'][] = [
                    'product_id'    => $product->id,
                    'variant_id'    => $variant->id,
                    'product_name'  => $product->name,
                    'variant_label' => $label,
                    'quantity'      => $quantity,
                    'price'         => $price,
                    'line_total'    => $lineTotal,
                    'weight_kg'     => $weightKg * $quantity,
                    'free'          => (bool) $product->is_free_shipping,
                ];

                $result['subtotal']  += $lineTotal;
                $result['weight_kg'] += $weightKg * $quantity;
            }
        }

        // Some requested variants no longer exist / are inactive.
        if (! $result['error'] && count($result['lines']) !== count($wanted)) {
            $result['error'] = 'কার্টের কিছু আইটেম আর পাওয়া যাচ্ছে না। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।';
        }

        // Free delivery only when EVERY line's product is flagged free-shipping.
        $result['all_free'] = ! empty($result['lines'])
            && collect($result['lines'])->every(fn (array $line) => $line['free']);

        return $result;
    }

    /** Delivery charge, using the same ShippingZone logic as the main checkout. */
    private function shippingFor($zoneId, array $cart): float
    {
        if (empty($zoneId)) {
            return 0.0;
        }

        $zone = ShippingZone::active()->find($zoneId);

        if (! $zone) {
            return 0.0;
        }

        return (float) $zone->calculateCharge($cart['subtotal'], $cart['weight_kg'], $cart['all_free']);
    }

    /** Snapshot stored on incomplete orders (same shape the other landings use). */
    private function cartSnapshot(array $cart): ?array
    {
        if (empty($cart['lines'])) {
            return null;
        }

        return collect($cart['lines'])->map(fn (array $line) => [
            'product_id' => $line['product_id'],
            'variant_id' => $line['variant_id'],
            'name'       => $line['product_name'] . ' — ' . $line['variant_label'],
            'quantity'   => $line['quantity'],
            'price'      => $line['price'],
        ])->all();
    }

    /** Build the payload IncompleteOrderService::save() expects. */
    private function incompleteData(array $source, array $cart): array
    {
        $shipping = $this->shippingFor($source['shipping_zone_id'] ?? null, $cart);

        return [
            'name'             => (string) ($source['name'] ?? ''),
            'phone'            => (string) ($source['phone'] ?? ''),
            'email'            => $source['email'] ?? null,
            'address'          => $source['address'] ?? null,
            'city'             => $source['city'] ?? null,
            'postal_code'      => $source['thana'] ?? null,
            'shipping_zone_id' => $source['shipping_zone_id'] ?? null,
            'cart_snapshot'    => $this->cartSnapshot($cart),
            'subtotal'         => $cart['subtotal'],
            'shipping_cost'    => $shipping,
            'total'            => $cart['subtotal'] + $shipping,
        ];
    }

    /** Save an incomplete order after validation passed but a fraud-guard layer rejected it. */
    private function saveIncompleteFromValidated(array $validated, string $reason): void
    {
        $cart = $this->resolveCart($validated['cart'] ?? []);

        app(IncompleteOrderService::class)->save(
            source: 'landing',
            data: $this->incompleteData($validated, $cart),
            failedReason: $reason,
            landingSlug: self::LANDING_SLUG,
        );
    }

    /** CAPI custom_data for AddToCart / InitiateCheckout. */
    private function trackingData(array $cart): array
    {
        if (empty($cart['lines'])) {
            return [
                'content_ids'  => $this->loadProducts()->pluck('id')->all(),
                'content_type' => 'product',
                'value'        => 0,
                'currency'     => 'BDT',
            ];
        }

        return [
            'content_ids'  => collect($cart['lines'])->pluck('product_id')->unique()->values()->all(),
            'content_type' => 'product',
            'value'        => $cart['subtotal'],
            'currency'     => 'BDT',
        ];
    }

    /** Bangla validation messages for the order form. */
    private function validationMessages(): array
    {
        return [
            'name.required'             => 'আপনার নাম লিখুন।',
            'phone.required'            => 'মোবাইল নম্বর লিখুন।',
            'email.required'            => 'ইমেইল লিখুন।',
            'email.email'               => 'সঠিক ইমেইল ঠিকানা দিন।',
            'address.required'          => 'বিস্তারিত ঠিকানা লিখুন।',
            'city.required'             => 'জেলার নাম লিখুন।',
            'thana.required'            => 'থানার নাম লিখুন।',
            'shipping_zone_id.required' => 'ডেলিভারি এলাকা বেছে নিন।',
            'shipping_zone_id.exists'   => 'ডেলিভারি এলাকাটি সঠিক নয়, আবার বেছে নিন।',
            'cart.required'             => 'আপনার কার্ট খালি। পছন্দের শুঁটকি বেছে নিন।',
            'cart.min'                  => 'আপনার কার্ট খালি। পছন্দের শুঁটকি বেছে নিন।',
        ];
    }

    /**
     * Mirrors App\Livewire\Shop\Checkout::loadFieldSettings() so this page
     * always reflects Admin → Settings → Checkout field configuration.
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
}
