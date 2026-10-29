<?php

namespace App\Services;

use App\Jobs\SendFacebookConversionEvent;
use App\Models\FbCapiEvent;
use App\Models\Setting;
use Illuminate\Support\Str;

class FacebookConversionService
{
    public static function hash(?string $value): ?string
    {
        if (!$value) return null;
        return hash('sha256', strtolower(trim($value)));
    }

    public static function send(
        string $eventName,
        string $eventId,
        array $customData = [],
        ?string $email = null,
        ?string $phone = null,
        ?int $orderId = null,
        array $extraUserData = [],
        array $context = []
    ): bool {
        $pixelId   = Setting::get('facebook_pixel_id');
        $workerUrl = Setting::get('cf_worker_url');
        $enabled   = Setting::get('facebook_pixel_enabled', '1');

        // Mirror to TikTok first. It is a no-op until a TikTok Pixel ID is saved,
        // and it never throws, so Facebook sending below is unaffected.
        $tiktokQueued = TikTokConversionService::send(
            $eventName,
            $eventId,
            $customData,
            $email,
            $phone,
            $orderId,
            $extraUserData,
            $context
        );

        if (!$pixelId || !$workerUrl || $enabled !== '1') return $tiktokQueued;

        $request = request();

        // For events confirmed/resent later by an admin (Purchase), the
        // CURRENT request() is the admin's own browser — not the customer's.
        // $context lets the caller pass the customer's ORIGINAL
        // ip/user_agent/fbc/fbp/url (captured at order-creation time) so we
        // never report the admin's session to Meta instead of the buyer's.
        $ip             = $context['ip']               ?? $request->ip();
        $userAgent      = $context['user_agent']        ?? $request->userAgent();
        $fbc            = array_key_exists('fbc', $context) ? $context['fbc'] : $request->cookie('_fbc');
        $fbp            = array_key_exists('fbp', $context) ? $context['fbp'] : $request->cookie('_fbp');
        $eventSourceUrl = $context['event_source_url']  ?? $request->headers->get('referer', url()->current());

        $userData = [
            'client_ip_address' => $ip,
            'client_user_agent' => $userAgent,
            'fbc' => $fbc,
            'fbp' => $fbp,
        ];
        if ($email) $userData['em'] = [self::hash($email)];
        if ($phone) {
            // Meta expects the country code: 01712345678 → 8801712345678
            $digits = preg_replace('/\D/', '', $phone);
            if (str_starts_with($digits, '0')) {
                $digits = '880' . substr($digits, 1);
            } elseif (! str_starts_with($digits, '880')) {
                $digits = '880' . $digits;
            }
            $userData['ph'] = [self::hash($digits)];
        }

        // Additional matchable parameters (fn, ln, ct, zp, country, external_id) —
        // each entry is expected pre-hashed and wrapped in an array by the caller.
        // Anything with a null/empty hash is dropped so we never send `[null]`
        // to Meta, which would hurt rather than help match quality.
        foreach ($extraUserData as $key => $value) {
            $value = array_values(array_filter((array) $value, fn ($v) => !empty($v)));
            if (! empty($value)) {
                $userData[$key] = $value;
            }
        }

        $payload = [
            'pixel_id' => $pixelId,
            'event_name' => $eventName,
            'event_id' => $eventId,
            'event_time' => $context['event_time'] ?? now()->timestamp,
            'event_source_url' => $eventSourceUrl,
            'user_data' => $userData,
            'custom_data' => $customData,
        ];

        // Optional: route events as Meta test events without redeploying the worker.
        // Toggle via Setting::get('fb_test_event_code') in the admin panel.
        // IMPORTANT: leave this empty in normal operation — while set, ALL server-side
        // events are marked as test events and excluded from real ad reporting/optimization.
        $testEventCode = Setting::get('fb_test_event_code');
        if (!empty($testEventCode)) {
            $payload['test_event_code'] = $testEventCode;
        }

        // Persist the event first so nothing is lost even if the queue/worker/Meta
        // is unreachable — this row is our durable record independent of Meta.
        $event = FbCapiEvent::create([
            'event_name'      => $eventName,
            'event_id'        => $eventId,
            'order_id'        => $orderId,
            'pixel_id'        => $pixelId,
            'worker_url'      => $workerUrl,
            'request_payload' => $payload,
            'status'          => 'pending',
            'attempts'        => 0,
        ]);

        // Dispatched to the queue — checkout no longer blocks on the Facebook/Worker
        // round-trip, and failures are retried automatically (see job's $tries/$backoff).
        SendFacebookConversionEvent::dispatch($event->id);

        return true;
    }
}
