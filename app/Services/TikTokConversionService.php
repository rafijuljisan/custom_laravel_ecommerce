<?php

namespace App\Services;

use App\Jobs\SendTikTokConversionEvent;
use App\Models\FbCapiEvent;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;

/**
 * Server-side TikTok Events API sender.
 *
 * Called from FacebookConversionService::send() with the same arguments, so every
 * existing tracking call also reaches TikTok. It does nothing (returns false) until
 * a TikTok Pixel ID is saved, the toggle is on and the worker URL exists.
 */
class TikTokConversionService
{
    /** Facebook-style event name => TikTok standard event name. */
    private const EVENT_MAP = [
        'ViewContent'      => 'ViewContent',
        'AddToCart'        => 'AddToCart',
        'InitiateCheckout' => 'InitiateCheckout',
        'Purchase'         => 'CompletePayment',
        'Contact'          => 'Contact',
    ];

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
        try {
            $pixelId   = trim((string) Setting::get('tiktok_pixel_id'));
            $workerUrl = Setting::get('cf_worker_url');
            $enabled   = Setting::get('tiktok_pixel_enabled', '1');

            if ($pixelId === '' || ! $workerUrl || $enabled !== '1') {
                return false;
            }

            $ttEvent = self::EVENT_MAP[$eventName]
                ?? (in_array($eventName, OrderLifecycleTracker::eventNames(), true) ? $eventName : null);

            // Events TikTok has no equivalent for (e.g. view_cart) are skipped.
            if ($ttEvent === null) {
                return false;
            }

            $request = request();

            // $context carries the CUSTOMER's original values for events sent later
            // by an admin or a courier webhook (see FacebookConversionService).
            $ip        = $context['ip'] ?? $request->ip();
            $userAgent = $context['user_agent'] ?? $request->userAgent();
            $ttclid    = array_key_exists('ttclid', $context) ? $context['ttclid'] : $request->cookie('ttclid');
            $ttp       = array_key_exists('ttp', $context) ? $context['ttp'] : $request->cookie('_ttp');
            $url       = $context['event_source_url'] ?? $request->headers->get('referer', url()->current());

            $user = array_filter([
                'ip'          => self::scalar($ip),
                'user_agent'  => self::scalar($userAgent),
                'ttclid'      => self::scalar($ttclid),
                'ttp'         => self::scalar($ttp),
                'email'       => FacebookConversionService::hash($email),
                'phone'       => FacebookConversionService::hash(self::toE164($phone)),
                // May arrive as [hash] (Facebook style) or a plain string.
                'external_id' => self::scalar($extraUserData['external_id'] ?? null),
            ], fn ($v) => $v !== null && $v !== '');

            $event = [
                'event'      => $ttEvent,
                'event_time' => $context['event_time'] ?? now()->timestamp,
                'event_id'   => $eventId,
                'user'       => $user,
                'page'       => ['url' => self::scalar($url)],
            ];

            $properties = self::buildProperties($customData);
            if (! empty($properties)) {
                $event['properties'] = $properties;
            }

            $payload = [
                'platform' => 'tiktok',
                'pixel_id' => $pixelId,
                'event'    => $event,
            ];

            $testEventCode = Setting::get('tiktok_test_event_code');
            if (! empty($testEventCode)) {
                $payload['test_event_code'] = $testEventCode;
            }

            // Token saved in Admin Settings. If empty, the worker falls back to its
            // TIKTOK_ACCESS_TOKEN secret.
            $accessToken = trim((string) Setting::get('tiktok_access_token'));
            if ($accessToken !== '') {
                $payload['access_token'] = $accessToken;
            }

            // Durable record first, then queue (same pattern as Facebook).
            $row = FbCapiEvent::create([
                'platform'        => 'tiktok',
                'event_name'      => $ttEvent,
                'event_id'        => $eventId,
                'order_id'        => $orderId,
                'pixel_id'        => $pixelId,
                'worker_url'      => $workerUrl,
                'request_payload' => $payload,
                'status'          => 'pending',
                'attempts'        => 0,
            ]);

            SendTikTokConversionEvent::dispatch($row->id);

            return true;
        } catch (\Throwable $e) {
            // TikTok must never break checkout or the Facebook send.
            Log::warning('TikTok event skipped: ' . $e->getMessage(), ['event' => $eventName]);

            return false;
        }
    }

    private static function buildProperties(array $customData): array
    {
        $ids = collect((array) ($customData['content_ids'] ?? []))
            ->flatten()
            ->map(fn ($id) => self::scalar($id))
            ->filter()
            ->values()
            ->all();

        $contents = array_map(
            fn ($id) => ['content_id' => $id, 'content_type' => 'product'],
            $ids
        );

        $quantity = self::scalar($customData['num_items'] ?? null);

        return array_filter([
            'currency'     => self::scalar($customData['currency'] ?? null),
            'value'        => isset($customData['value']) && is_numeric($customData['value'])
                ? (float) $customData['value']
                : null,
            'content_type' => self::scalar($customData['content_type'] ?? null),
            'content_name' => self::scalar($customData['content_name'] ?? null),
            'order_id'     => self::scalar($customData['order_id'] ?? null),
            'quantity'     => $quantity !== null ? (int) $quantity : null,
            'contents'     => $contents ?: null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /**
     * TikTok expects plain strings where Facebook accepts arrays.
     * Arrays are flattened to their first non-empty scalar; anything else becomes null.
     */
    private static function scalar(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = collect($value)
                ->flatten()
                ->first(fn ($v) => is_scalar($v) && $v !== '');
        }

        if (! is_scalar($value)) {
            return null;
        }

        $value = (string) $value;

        return $value === '' ? null : $value;
    }

    /** 01712345678 -> +8801712345678 (TikTok hashes the E.164 number). */
    private static function toE164(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '880' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '880')) {
            $digits = '880' . $digits;
        }

        return '+' . $digits;
    }
}
