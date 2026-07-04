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

        try {
            Http::timeout(3)->post($workerUrl, [
                'pixel_id' => $pixelId,
                'event_name' => $eventName,
                'event_id' => $eventId,
                'event_time' => now()->timestamp,
                'event_source_url' => $request->headers->get('referer', url()->current()),
                'user_data' => $userData,
                'custom_data' => $customData,
            ]);
        } catch (\Throwable $e) {
            report($e); // never break checkout flow if the worker is down
        }
    }
}
