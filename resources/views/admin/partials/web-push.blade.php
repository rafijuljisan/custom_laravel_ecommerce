{{--
    Admin web push (FCM). Included once from the admin layout.
    Renders nothing unless the Firebase web config is present in .env.
--}}
@php
    $webPush = (array) config('services.fcm.web', []);

    $webPushReady = auth()->check()
        && filled($webPush['api_key'] ?? null)
        && filled($webPush['project_id'] ?? null)
        && filled($webPush['messaging_sender_id'] ?? null)
        && filled($webPush['app_id'] ?? null)
        && filled($webPush['vapid_key'] ?? null);

    $webPushFirebaseConfig = [
        'apiKey'            => $webPush['api_key'] ?? null,
        'authDomain'        => $webPush['auth_domain'] ?? null,
        'projectId'         => $webPush['project_id'] ?? null,
        'messagingSenderId' => $webPush['messaging_sender_id'] ?? null,
        'appId'             => $webPush['app_id'] ?? null,
    ];
@endphp

@if ($webPushReady)
    <div id="web-push-prompt"
         class="hidden fixed bottom-4 right-4 z-50 w-80 rounded-2xl border border-gray-100 bg-white p-4 shadow-xl">
        <div class="flex items-start gap-3">
            <div class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold text-gray-900">Enable desktop notifications</p>
                <p class="mt-0.5 text-xs text-gray-500">
                    Get alerts for new orders and team messages, even when this tab is in the background.
                </p>
                <div class="mt-3 flex items-center gap-2">
                    <button type="button" id="web-push-enable"
                            class="rounded-lg bg-primary-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-700">
                        Enable
                    </button>
                    <button type="button" id="web-push-dismiss"
                            class="rounded-lg px-3 py-1.5 text-xs font-medium text-gray-500 transition hover:bg-gray-100">
                        Not now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script type="module">
        import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
        import { getMessaging, getToken, onMessage, isSupported } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging.js';

        const FIREBASE_CONFIG = @json($webPushFirebaseConfig);
        const VAPID_KEY       = @json($webPush['vapid_key']);
        const ENDPOINT        = @json(route('admin.device-tokens.store'));
        const USER_ID         = @json(auth()->id());
        const SW_URL          = '/firebase-messaging-sw.js';

        const STATE_KEY   = 'admin_web_push_state';
        const DISMISS_KEY = 'admin_web_push_dismissed_at';
        const RESYNC_MS   = 24 * 60 * 60 * 1000;      // re-send token to server once a day
        const DISMISS_MS  = 7 * 24 * 60 * 60 * 1000;  // re-offer the prompt after a week

        const read = (key) => { try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; } };
        const write = (key, value) => { try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) {} };
        const remove = (key) => { try { localStorage.removeItem(key); } catch (e) {} };

        function api(method, token) {
            const meta = document.querySelector('meta[name="csrf-token"]');

            return fetch(ENDPOINT, {
                method: method,
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': meta ? meta.content : '',
                },
                body: JSON.stringify({ token: token }),
            });
        }

        // Remove this browser's token from the server before logging out,
        // so a signed-out admin stops receiving alerts.
        document.querySelectorAll('form[action$="/logout"]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                const state = read(STATE_KEY);

                if (!state || !state.token) {
                    return;
                }

                event.preventDefault();

                try {
                    await Promise.race([
                        api('DELETE', state.token),
                        new Promise((resolve) => setTimeout(resolve, 1500)),
                    ]);
                } catch (e) {}

                remove(STATE_KEY);
                form.submit();
            });
        });

        let messaging = null;
        let swRegistration = null;

        async function registerWorker() {
            if (!swRegistration) {
                swRegistration = await navigator.serviceWorker.register(SW_URL, { scope: '/' });
                await navigator.serviceWorker.ready;
            }

            return swRegistration;
        }

        async function syncToken() {
            try {
                const registration = await registerWorker();
                const token = await getToken(messaging, {
                    vapidKey: VAPID_KEY,
                    serviceWorkerRegistration: registration,
                });

                if (!token) {
                    return false;
                }

                const state = read(STATE_KEY);
                const fresh = state
                    && state.token === token
                    && state.userId === USER_ID
                    && (Date.now() - state.syncedAt) < RESYNC_MS;

                if (fresh) {
                    return true;
                }

                const response = await api('POST', token);

                if (!response.ok) {
                    throw new Error('Server responded with HTTP ' + response.status);
                }

                write(STATE_KEY, { token: token, userId: USER_ID, syncedAt: Date.now() });

                return true;
            } catch (error) {
                console.warn('[web-push] could not register this browser', error);
                return false;
            }
        }

        (async function init() {
            if (!('serviceWorker' in navigator) || !('Notification' in window) || !(await isSupported())) {
                return;
            }

            messaging = getMessaging(initializeApp(FIREBASE_CONFIG));

            // Foreground: FCM does not auto-display while the tab is focused,
            // so show the notification ourselves.
            onMessage(messaging, (payload) => {
                const notification = payload.notification || {};
                const link = (payload.fcmOptions && payload.fcmOptions.link)
                    || (payload.data && payload.data.url)
                    || null;

                registerWorker().then((registration) => {
                    registration.showNotification(notification.title || 'New notification', {
                        body: notification.body || '',
                        icon: notification.icon || undefined,
                        tag: payload.messageId,
                        data: { link: link },
                    });
                }).catch(() => {});
            });

            if (Notification.permission === 'granted') {
                await syncToken();
                return;
            }

            if (Notification.permission !== 'default') {
                return; // blocked: the admin must re-allow it in browser site settings
            }

            const dismissedAt = read(DISMISS_KEY);

            if (dismissedAt && (Date.now() - dismissedAt) < DISMISS_MS) {
                return;
            }

            const prompt = document.getElementById('web-push-prompt');
            prompt.classList.remove('hidden');

            document.getElementById('web-push-enable').addEventListener('click', async () => {
                const result = await Notification.requestPermission();
                prompt.classList.add('hidden');

                if (result === 'granted') {
                    await syncToken();
                }
            });

            document.getElementById('web-push-dismiss').addEventListener('click', () => {
                write(DISMISS_KEY, Date.now());
                prompt.classList.add('hidden');
            });
        })();
    </script>
@endif
