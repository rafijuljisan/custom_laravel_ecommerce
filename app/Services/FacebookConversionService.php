<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FacebookConversionService
{
    public static function hash(?string $value): ?string
    {
        if (!$value) return null;
        return hash('sha256', strtolower(trim($value)));
    }

    public static function send(string $eventName, string $eventId, array $customData = [], ?string $email = null, ?string $phone = null): void
    {
        $pixelId = Setting::get('facebook_pixel_id');
        $workerUrl = Setting::get('cf_worker_url');
        $enabled = Setting::get('facebook_pixel_enabled', '1');

        if (!$pixelId || !$workerUrl || $enabled !== '1') return;

        $request = request();

        $userData = [
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbc' => $request->cookie('_fbc'),
            'fbp' => $request->cookie('_fbp'),
        ];
        if ($email) $userData['em'] = [self::hash($email)];
        if ($phone) $userData['ph'] = [self::hash(preg_replace('/\D/', '', $phone))];

        $payload = [
            'pixel_id' => $pixelId,
            'event_name' => $eventName,
            'event_id' => $eventId,
            'event_time' => now()->timestamp,
            'event_source_url' => $request->headers->get('referer', url()->current()),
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

        try {
            Http::timeout(3)->post($workerUrl, $payload);
        } catch (\Throwable $e) {
            report($e); // never break checkout flow if the worker is down
        }
    }
}
