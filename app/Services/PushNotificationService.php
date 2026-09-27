<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Central place for sending mobile push notifications.
 *
 * RIGHT NOW: Firebase is not configured, so send() just logs and returns.
 * Nothing elsewhere in the app needs to change because of this.
 *
 * TO TURN ON PUSH LATER:
 *   1. composer require kreait/firebase-php
 *   2. Put your service-account JSON somewhere private and set
 *      FIREBASE_CREDENTIALS=/absolute/path/to/file.json in .env
 *   3. Fill in the marked block inside send() below.
 * Every future call site that uses notifyUser()/notifyAdmins() then starts
 * delivering real pushes instantly, with no other code changes.
 */
class PushNotificationService
{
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
        if (empty($tokens)) {
            return;
        }

        if (! $this->isConfigured()) {
            Log::info('Push notification skipped (Firebase not configured)', [
                'title'  => $title,
                'body'   => $body,
                'tokens' => count($tokens),
            ]);
            return;
        }

        // ── Fill this in once Firebase is connected ──────────────────────
        // $messaging = (new \Kreait\Firebase\Factory)
        //     ->withServiceAccount(config('services.fcm.credentials'))
        //     ->createMessaging();
        //
        // $messaging->sendMulticast(
        //     \Kreait\Firebase\Messaging\CloudMessage::new()
        //         ->withNotification(['title' => $title, 'body' => $body])
        //         ->withData($data),
        //     $tokens
        // );
    }
}