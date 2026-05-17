<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AnalyticsService
{
    private static function pixelId(): ?string
    {
        return Setting::get('facebook_pixel_id');
    }

    private static function accessToken(): ?string
    {
        return Setting::get('facebook_conversions_api_token');
    }

    /**
     * Send a server-side event to Facebook Conversions API
     */
    public static function facebookServerEvent(
        string $eventName,
        array  $customData = [],
        ?string $email = null,
        ?string $phone = null,
    ): void {
        $pixelId     = self::pixelId();
        $accessToken = self::accessToken();

        if (!$pixelId || !$accessToken) return;

        $userData = [
            'client_ip_address' => request()->ip(),
            'client_user_agent' => request()->userAgent(),
            'fbc'               => request()->cookie('_fbc'),
            'fbp'               => request()->cookie('_fbp'),
        ];

        if ($email) {
            $userData['em'] = hash('sha256', strtolower(trim($email)));
        }
        if ($phone) {
            $userData['ph'] = hash('sha256', preg_replace('/\D/', '', $phone));
        }

        $payload = [
            'data' => [[
                'event_name'       => $eventName,
                'event_time'       => time(),
                'event_source_url' => request()->url(),
                'action_source'    => 'website',
                'user_data'        => $userData,
                'custom_data'      => $customData,
            ]],
        ];

        try {
            Http::post(
                "https://graph.facebook.com/v19.0/{$pixelId}/events?access_token={$accessToken}",
                $payload
            );
        } catch (\Exception $e) {
            Log::error('Facebook CAPI error: ' . $e->getMessage());
        }
    }

    /**
     * Track Purchase (call after order is placed)
     */
    public static function trackPurchase(\App\Models\Order $order): void
    {
        // GA4 — client side handled via Blade event below
        // Facebook CAPI — server side
        self::facebookServerEvent(
            eventName:  'Purchase',
            customData: [
                'currency' => 'BDT',
                'value'    => $order->total_amount,
                'order_id' => $order->id,
            ],
            email: $order->user?->email,
        );
    }

    /**
     * Track AddToCart (call from CartService)
     */
    public static function trackAddToCart(\App\Models\Product $product, int $quantity = 1): void
    {
        self::facebookServerEvent(
            eventName:  'AddToCart',
            customData: [
                'currency'    => 'BDT',
                'value'       => $product->effective_price * $quantity,
                'content_ids' => [$product->id],
                'content_type'=> 'product',
            ],
        );
    }

    /**
     * Track ViewContent (call from ProductDetail)
     */
    public static function trackViewContent(\App\Models\Product $product): void
    {
        self::facebookServerEvent(
            eventName:  'ViewContent',
            customData: [
                'currency'     => 'BDT',
                'value'        => $product->effective_price,
                'content_ids'  => [$product->id],
                'content_name' => $product->name,
                'content_type' => 'product',
            ],
        );
    }
}
