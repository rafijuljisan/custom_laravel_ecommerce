<?php

namespace App\Services;

use Illuminate\Support\Str;

class AnalyticsService
{
    /**
     * Track Purchase (call after order is placed) — server-side via Cloudflare Worker
     */
    public static function trackPurchase(\App\Models\Order $order): void
    {
        // Guard: Purchase must fire exactly once per order, no matter how many
        // places in the app call this (checkout flow, order-success fallback, etc).
        if (! empty($order->fb_purchase_sent_at)) {
            return;
        }

        if (empty($order->fb_event_id)) {
            $order->fb_event_id = (string) Str::uuid();
        }
        $order->fb_purchase_sent_at = now();
        $order->save();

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
            $order->id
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
