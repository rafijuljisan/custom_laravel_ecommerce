<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Notifications\Notification;

/**
 * Sends a notification as an FCM push. The notification class must define
 * toFcm($notifiable): array{title: string, body: string, data?: array}.
 */
class FcmChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! method_exists($notification, 'toFcm')) {
            return;
        }

        $message = $notification->toFcm($notifiable);

        app(PushNotificationService::class)->notifyUser(
            $notifiable,
            $message['title'],
            $message['body'],
            $message['data'] ?? []
        );
    }
}
