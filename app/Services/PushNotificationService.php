<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\AndroidConfig;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\WebPushConfig;
use Throwable;

/**
 * Central place for sending mobile push notifications (FCM HTTP v1).
 *
 * Every call site uses notifyUser() / notifyAdmins(). Failures are logged and
 * swallowed so a push problem can never break order placement or mail.
 * Tokens FCM reports as unregistered are deleted automatically.
 */
class PushNotificationService
{
    /** Must match the channel id created in the Flutter app. */
    private const ANDROID_CHANNEL_ID = 'orders';

    private ?Messaging $messaging = null;

    public function isConfigured(): bool
    {
        $path = config('services.fcm.credentials');

        return filled($path) && file_exists($path);
    }

    public function notifyUser(User $user, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::where('user_id', $user->id)->pluck('token');

        $this->send($tokens->all(), $title, $body, $data);
    }

    public function notifyAdmins(string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::whereHas('user', fn ($q) => $q->where('is_admin', true))
            ->pluck('token');

        $this->send($tokens->all(), $title, $body, $data);
    }

    private function send(array $tokens, string $title, string $body, array $data): void
    {
        $tokens = array_values(array_unique(array_filter($tokens)));

        if (empty($tokens)) {
            return;
        }

        if (! $this->isConfigured()) {
            Log::info('Push notification skipped (Firebase not configured)', [
                'title'  => $title,
                'tokens' => count($tokens),
            ]);
            return;
        }

        try {
            $messaging = $this->messaging();

            // FCM data payload values must all be strings.
            $payload = [];
            foreach ($data as $key => $value) {
                $payload[(string) $key] = is_scalar($value) || $value === null
                    ? (string) $value
                    : json_encode($value);
            }

            $androidConfig = AndroidConfig::fromArray([
                'priority'     => 'high',
                'notification' => [
                    'channel_id' => self::ANDROID_CHANNEL_ID,
                    'sound'      => 'default',
                ],
            ]);

            $webPushConfig = $this->webPushConfig($data);

            foreach ($tokens as $token) {
                try {
                    $message = CloudMessage::new()
                        ->toToken($token)
                        ->withNotification(Notification::create($title, $body))
                        ->withData($payload)
                        ->withAndroidConfig($androidConfig)
                        ->withWebPushConfig($webPushConfig);

                    $messaging->send($message);
                } catch (NotFound $e) {
                    // Token is no longer valid (app uninstalled / token rotated).
                    DeviceToken::where('token', $token)->delete();
                } catch (Throwable $e) {
                    Log::warning('Push send failed for one token: ' . $e->getMessage());
                }
            }
        } catch (Throwable $e) {
            Log::error('Push notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Web-only options (ignored by Android/iOS): icon and click target.
     */
    private function webPushConfig(array $data): WebPushConfig
    {
        $config = ['headers' => ['Urgency' => 'high']];

        if ($icon = $this->webIcon()) {
            $config['notification'] = ['icon' => $icon];
        }

        try {
            $link = $this->resolveWebLink($data);
        } catch (Throwable $e) {
            $link = '';
        }

        // FCM rejects non-HTTPS links, and a rejected link would fail the
        // whole message (mobile tokens included), so only set it on HTTPS.
        if (str_starts_with($link, 'https://')) {
            $config['fcm_options'] = ['link' => $link];
        }

        return WebPushConfig::fromArray($config);
    }

    private function webIcon(): ?string
    {
        try {
            $favicon = Setting::get('store_favicon');

            return $favicon ? url(Storage::url($favicon)) : null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Where a click on the desktop notification should open.
     */
    private function resolveWebLink(array $data): string
    {
        if (! empty($data['url']) && is_string($data['url'])) {
            return url($data['url']);
        }

        if (! empty($data['order_id']) && is_scalar($data['order_id'])) {
            return route('admin.orders.show', ['order' => $data['order_id']]);
        }

        $type = is_scalar($data['type'] ?? null) ? strtolower((string) $data['type']) : '';

        if (str_contains($type, 'chat')) {
            return route('admin.chat');
        }

        return route('admin.dashboard');
    }

    private function messaging(): Messaging
    {
        return $this->messaging ??= (new Factory)
            ->withServiceAccount(config('services.fcm.credentials'))
            ->createMessaging();
    }
}
