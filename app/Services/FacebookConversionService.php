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
        ?int $orderId = null
    ): void {
        $pixelId   = Setting::get('facebook_pixel_id');
        $workerUrl = Setting::get('cf_worker_url');
        $enabled   = Setting::get('facebook_pixel_enabled', '1');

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
    }
}
