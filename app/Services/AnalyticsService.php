<?php

namespace App\Services;

use Illuminate\Support\Str;

class AnalyticsService
{
    /**
     * Fire the Purchase event to Meta.
     *
     * IMPORTANT: this is now a MANUAL action only, triggered by an admin
     * clicking "Confirm Purchase" in the Orders panel — it is intentionally
     * NOT called automatically at order creation anymore. This prevents
     * fake/fraudulent orders from polluting ad optimization data (Meta
     * learns from every Purchase event it receives, so sending events for
     * bot/fraud orders actively makes ad targeting worse).
     *
     * @param bool $force When true, re-sends even if already confirmed —
     *                    used by the admin "Resend" action. The original
     *                    fb_event_id is preserved on resend so Meta's
     *                    dedup against any client-side pixel fire still works.
     */
    public static function trackPurchase(\App\Models\Order $order, bool $force = false, ?int $confirmedByUserId = null): void
    {
        if (! $force && ! empty($order->fb_purchase_sent_at)) {
            return;
        }

        if (empty($order->fb_event_id)) {
            $order->fb_event_id = (string) Str::uuid();
        }
        // fb_purchase_sent_at is saved only after the event is queued (see below).

        // ── Extra matchable parameters for higher Event Match Quality ──
        $extraUserData = self::orderExtraUserData($order);

        // CRITICAL: Purchase is confirmed by an admin, possibly hours/days
        // after the order was placed, from the ADMIN's own browser. Using
        // live request() here would report the admin's IP/UA/cookies/URL
        // instead of the customer's — breaking attribution and tanking EMQ.
        // Always use what was captured on the order at creation time.
        $queued = FacebookConversionService::send(
            'Purchase',
            $order->fb_event_id,
            [
                'value'        => (float) $order->total,
                'currency'     => 'BDT',
                'content_ids'  => $order->items->pluck('product_id')->toArray(),
                'content_type' => 'product',
                'contents'     => $order->items
                    ->filter(fn ($item) => ! empty($item->product_id))
                    ->map(fn ($item) => [
                        'id'         => $item->product_id,
                        'quantity'   => (int) $item->quantity,
                        'item_price' => (float) $item->unit_price,
                    ])
                    ->values()
                    ->all(),
                'num_items'    => $order->items->sum('quantity'),
                'order_id'     => $order->order_number ?? (string) $order->id,
            ],
            $order->customer_email,
            $order->customer_phone,
            $order->id,
            $extraUserData,
            [
                'ip'               => $order->ip_address,
                'user_agent'       => $order->user_agent,
                'fbc'              => $order->fbc,
                'fbp'              => $order->fbp,
                'ttclid'           => $order->ttclid,
                'ttp'              => $order->ttp,
                'event_source_url' => $order->landing_url,
                // Use the real order time while Meta still accepts it (7-day limit).
                'event_time'       => ($order->created_at && $order->created_at->gt(now()->subDays(6)))
                                        ? $order->created_at->timestamp
                                        : null,
            ]
        );

        if (! $queued) {
            throw new \RuntimeException(
                'Purchase event was not sent: Meta pixel ID, Cloudflare worker URL or the pixel-enabled setting is missing in Admin → Settings.'
            );
        }

        $order->fb_purchase_sent_at   = now();
        $order->purchase_confirmed_by = $confirmedByUserId;
        $order->save();

        // Server-only custom event, sent once per order (a Purchase resend won't repeat it).
        try {
            OrderLifecycleTracker::track($order, OrderLifecycleTracker::CONFIRMED);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('OrderConfirmed event skipped: ' . $e->getMessage(), [
                'order' => $order->id,
            ]);
        }
    }

    /**
     * Track AddToCart server-side (optional, low priority — okay if it slightly
     * over/under counts vs the browser pixel since this isn't revenue-critical)
     */
    public static function trackAddToCart(\App\Models\Product $product, int $quantity = 1, ?string $eventId = null): void
    {
        FacebookConversionService::send(
            'AddToCart',
            $eventId ?? (string) Str::uuid(),
            [
                'currency'     => 'BDT',
                'value'        => $product->effective_price * $quantity,
                'content_ids'  => [$product->id],
                'content_type' => 'product',
            ]
        );
    }

    /**
     * Track ViewContent server-side (optional, same note as above)
     */
    public static function trackViewContent(\App\Models\Product $product, ?string $eventId = null): void
    {
        FacebookConversionService::send(
            'ViewContent',
            $eventId ?? (string) Str::uuid(),
            [
                'currency'     => 'BDT',
                'value'        => $product->effective_price,
                'content_ids'  => [$product->id],
                'content_name' => $product->name,
                'content_type' => 'product',
            ]
        );
    }

    /**
     * Track view_cart server-side. $eventId MUST match the eventID passed to
     * the browser's window.trackEvent('view_cart', ..., eventId) call on
     * resources/views/livewire/shop/cart-page.blade.php, or Meta will count
     * this as two separate events instead of deduping them into one.
     */
    public static function trackViewCart(\Illuminate\Support\Collection $cart, float $total, string $eventId): void
    {
        FacebookConversionService::send(
            'view_cart',
            $eventId,
            [
                'currency'     => 'BDT',
                'value'        => $total,
                'content_ids'  => $cart->pluck('id')->filter()->values()->toArray(),
                'content_type' => 'product',
                'num_items'    => $cart->count(),
            ]
        );
    }

    /**
     * Track InitiateCheckout server-side for /lp/{slug} landing pages.
     * $eventId must match the browser fbq()/ttq event id.
     */
    public static function trackInitiateCheckout(\App\Models\Product $product, string $eventId): void
    {
        FacebookConversionService::send(
            'InitiateCheckout',
            $eventId,
            [
                'currency'     => 'BDT',
                'value'        => $product->effective_price,
                'content_ids'  => [$product->id],
                'content_type' => 'product',
            ]
        );
    }

    /**
     * Hashed matching fields built from an order (shared by Purchase and lifecycle events).
     *
     * @return array<string, array<int, ?string>>
     */
    public static function orderExtraUserData(\App\Models\Order $order): array
    {
        [$first, $last] = self::splitName((string) $order->customer_name);

        // A stable per-customer id (the same buyer across orders) matches far better
        // than a per-order id. Falls back to the order id when no customer is linked.
        $externalId = $order->user_id ?: $order->id;

        return [
            'fn'          => [FacebookConversionService::hashText($first)],
            'ln'          => [FacebookConversionService::hashText($last)],
            'ct'          => [FacebookConversionService::hashText($order->city)],
            // 'zp' intentionally omitted: postal_code holds the thana name, not a zip code.
            'country'     => [FacebookConversionService::hash('bd')],
            'external_id' => [FacebookConversionService::hash((string) $externalId)],
        ];
    }

    /**
     * "Md. Rafiul Islam" => ['rafiul', 'islam']. Drops common honorifics, uses the first
     * remaining word as first name and the last word as last name (null for a single word).
     *
     * @return array{0: ?string, 1: ?string}
     */
    private static function splitName(string $name): array
    {
        $skip   = ['md', 'mst', 'mr', 'mrs', 'ms', 'dr'];
        $tokens = [];

        foreach (preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $plain = rtrim(mb_strtolower($token), '.');

            if (in_array($plain, $skip, true)) {
                continue;
            }

            $tokens[] = $token;
        }

        if (empty($tokens)) {
            return [null, null];
        }

        return [$tokens[0], count($tokens) > 1 ? end($tokens) : null];
    }
}
