<?php

namespace App\Http\Controllers;

use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Browser (Web Push) support for the admin panel.
 *
 * - serviceWorker(): serves /firebase-messaging-sw.js with the Firebase web
 *   config injected from .env (must live at the site root to cover all pages).
 * - store()/destroy(): register / unregister this browser's FCM token for the
 *   logged-in admin. Same device_tokens table as the Flutter app (platform=web).
 */
class WebPushController extends Controller
{
    private const FIREBASE_JS_VERSION = '10.12.2';

    public function serviceWorker(): Response
    {
        $web = (array) config('services.fcm.web', []);

        foreach (['api_key', 'project_id', 'messaging_sender_id', 'app_id'] as $key) {
            if (blank($web[$key] ?? null)) {
                abort(404);
            }
        }

        $firebaseConfig = json_encode([
            'apiKey'            => $web['api_key'],
            'authDomain'        => $web['auth_domain'] ?? null,
            'projectId'         => $web['project_id'],
            'messagingSenderId' => $web['messaging_sender_id'],
            'appId'             => $web['app_id'],
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $template = <<<'JS'
importScripts('https://www.gstatic.com/firebasejs/__FIREBASE_JS_VERSION__/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/__FIREBASE_JS_VERSION__/firebase-messaging-compat.js');

firebase.initializeApp(__FIREBASE_CONFIG__);

// Initialising messaging is enough: pushes that carry a "notification" block
// (ours always do) are displayed automatically by the SDK, and their click
// target comes from webpush.fcm_options.link set in PushNotificationService.
firebase.messaging();

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

// Click handler only for notifications we show ourselves while the admin tab
// is open (foreground). SDK-displayed ones are handled by the SDK.
self.addEventListener('notificationclick', (event) => {
    const data = event.notification.data || {};

    if (data.FCM_MSG || !data.link) {
        return;
    }

    event.notification.close();

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            for (const client of windows) {
                if (client.url === data.link && 'focus' in client) {
                    return client.focus();
                }
            }
            return self.clients.openWindow(data.link);
        })
    );
});
JS;

        $script = str_replace(
            ['__FIREBASE_CONFIG__', '__FIREBASE_JS_VERSION__'],
            [$firebaseConfig, self::FIREBASE_JS_VERSION],
            $template
        );

        return response($script, 200, [
            'Content-Type'           => 'application/javascript; charset=utf-8',
            'Cache-Control'          => 'no-cache, max-age=0',
            'Service-Worker-Allowed' => '/',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        // updateOrCreate by token: if another admin logs in on the same
        // browser, the token is re-assigned to them.
        DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id'      => $request->user()->id,
                'platform'     => 'web',
                'last_used_at' => now(),
            ]
        );

        return response()->json(['message' => 'Browser registered for notifications.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        DeviceToken::where('user_id', $request->user()->id)
            ->where('platform', 'web')
            ->where('token', $validated['token'])
            ->delete();

        return response()->json(['message' => 'Browser unregistered.']);
    }
}
