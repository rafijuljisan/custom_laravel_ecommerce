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
        $order->fb_purchase_sent_at   = now();
        $order->purchase_confirmed_by = $confirmedByUserId;
        $order->save();

        // ── Extra matchable parameters for higher Event Match Quality ──
        $nameParts = preg_split('/\s+/', trim((string) $order->customer_name), 2);
        $firstName = $nameParts[0] ?? null;
        $lastName  = $nameParts[1] ?? null;

        $extraUserData = [
            'fn'          => [FacebookConversionService::hash($firstName)],
            'ln'          => [FacebookConversionService::hash($lastName)],
            'ct'          => [FacebookConversionService::hash($order->city)],
            'zp'          => [FacebookConversionService::hash($order->postal_code)],
            'country'     => [FacebookConversionService::hash('bd')],
            'external_id' => [FacebookConversionService::hash((string) $order->id)],
        ];

        // CRITICAL: Purchase is confirmed by an admin, possibly hours/days
        // after the order was placed, from the ADMIN's own browser. Using
        // live request() here would report the admin's IP/UA/cookies/URL
        // instead of the customer's — breaking attribution and tanking EMQ.
        // Always use what was captured on the order at creation time.
        FacebookConversionService::send(
            'Purchase',
            $order->fb_event_id,
            [
                'value'        => $order->total,
                'currency'     => 'BDT',
                'content_ids'  => $order->items->pluck('product_id')->toArray(),
                'content_type' => 'product',
                'num_items'    => $order->items->sum('quantity'),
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
                'event_source_url' => $order->landing_url,
            ]
        );
    }

    /**
     * Track AddToCart server-side (optional, low priority — okay if it slightly
     * over/under counts vs the browser pixel since this isn't revenue-critical)
     */
    public static function trackAddToCart(\App\Models\Product $product, int $quantity = 1): void
    {
        FacebookConversionService::send(
            'AddToCart',
            (string) Str::uuid(),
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
    public static function trackViewContent(\App\Models\Product $product): void
    {
        FacebookConversionService::send(
            'ViewContent',
            (string) Str::uuid(),
            [
                'currency'     => 'BDT',
                'value'        => $product->effective_price,
                'content_ids'  => [$product->id],
                'content_name' => $product->name,
                'content_type' => 'product',
            ]
        );
    }
}
