<?php

namespace App\Services;

use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Customer delivery history from the Carrybee merchant dashboard.
 *
 * Carrybee has no public API for this, so it logs in the same way the
 * dashboard does (NextAuth credentials login) and calls the dashboard's own
 * customer lookup. Credentials come from CARRYBEE_PHONE / CARRYBEE_PASSWORD
 * (config/courier-checker.php), which are the merchant dashboard login, not
 * the booking API keys.
 *
 * Never throws for "customer not found" (that just means no history).
 * Throws \RuntimeException for real failures so callers can record them.
 */
class CarrybeeHistoryService
{
    private const DASHBOARD = 'https://merchant.carrybee.com';
    private const API_BASE  = 'https://api-merchant.carrybee.com';

    private const SESSION_KEY     = 'carrybee_dashboard_session';
    private const PAUSE_KEY       = 'carrybee_dashboard_login_paused';
    private const SESSION_MINUTES = 20;
    private const PAUSE_MINUTES   = 15;
    private const RESULT_HOURS    = 6;

    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)';

    // ---------------------------------------------------------------
    // Public API
    // ---------------------------------------------------------------

    public function isConfigured(): bool
    {
        return (string) config('courier-checker.carrybee.phone') !== ''
            && (string) config('courier-checker.carrybee.password') !== '';
    }

    /** Drops the cached result so the next check() asks Carrybee again. */
    public function forget(string $phone): void
    {
        Cache::forget('carrybee_customer_history:' . $this->normalizePhone($phone));
    }

    /**
     * @return array{
     *   success: int, cancel: int, total: int, success_ratio: ?float,
     *   total_orders: int, fraud_count: int, has_history: bool
     * }
     */
    public function check(string $phone, bool $fresh = false): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Carrybee dashboard login is not configured (CARRYBEE_PHONE / CARRYBEE_PASSWORD).');
        }

        $phone = $this->normalizePhone($phone);

        if (! preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            throw new \InvalidArgumentException('Invalid Bangladeshi phone number.');
        }

        $cacheKey = 'carrybee_customer_history:' . $phone;

        if ($fresh) {
            Cache::forget($cacheKey);
        }

        // Cache::remember does not store anything when the closure throws,
        // so failures are never cached.
        return Cache::remember(
            $cacheKey,
            now()->addHours(self::RESULT_HOURS),
            fn () => $this->fetchCustomer($phone)
        );
    }

    // ---------------------------------------------------------------
    // Customer lookup
    // ---------------------------------------------------------------

    private function fetchCustomer(string $phone, bool $allowRelogin = true): array
    {
        $session = $this->session();

        $response = Http::withHeaders([
                'User-Agent'    => self::USER_AGENT,
                'Accept'        => 'application/json',
                'Authorization' => 'Bearer ' . $session['token'],
            ])
            ->timeout(20)
            ->get(self::API_BASE . '/api/v2/businesses/' . rawurlencode($session['business']) . '/customers/' . $phone);

        // Expired / revoked token: drop the cached session and retry once.
        if (in_array($response->status(), [401, 403], true) && $allowRelogin) {
            Cache::forget(self::SESSION_KEY);

            return $this->fetchCustomer($phone, false);
        }

        // Carrybee answers 404 "Customer not found" for numbers it has never
        // delivered to. That is "unknown", not an error.
        if ($response->status() === 404 && stripos((string) $response->json('message'), 'not found') !== false) {
            return $this->emptyHistory();
        }

        if (! $response->successful()) {
            Log::warning('Carrybee customer lookup failed', [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 300),
            ]);

            throw new \RuntimeException(
                'Carrybee customer lookup failed (HTTP ' . $response->status() . ').',
                $response->status()
            );
        }

        $data = $response->json('data');

        if (! is_array($data)) {
            throw new \RuntimeException('Carrybee: unexpected customer response (missing "data").');
        }

        return $this->normalizeCustomer($data);
    }

    /**
     * Maps Carrybee's fields onto the same success/cancel shape the other
     * couriers use. success_rate (a percentage) is preferred over
     * total - cancelled, because "total_order" may include parcels that are
     * still in transit.
     */
    private function normalizeCustomer(array $data): array
    {
        $totalOrders = max(0, (int) ($data['total_order'] ?? 0));
        $cancel      = max(0, (int) ($data['cancelled_order'] ?? 0));
        $rate        = is_numeric($data['success_rate'] ?? null) ? (float) $data['success_rate'] : null;

        $success = $rate !== null
            ? (int) round($totalOrders * $rate / 100)
            : max(0, $totalOrders - $cancel);

        $success = max(0, min($success, $totalOrders));
        $total   = $success + $cancel;

        return [
            'success'       => $success,
            'cancel'        => $cancel,
            'total'         => $total,
            'success_ratio' => $total > 0 ? round(($success / $total) * 100, 2) : null,
            'total_orders'  => $totalOrders,
            'fraud_count'   => max(0, (int) ($data['fraud_count'] ?? 0)),
            'has_history'   => $totalOrders > 0,
        ];
    }

    private function emptyHistory(): array
    {
        return [
            'success'       => 0,
            'cancel'        => 0,
            'total'         => 0,
            'success_ratio' => null,
            'total_orders'  => 0,
            'fraud_count'   => 0,
            'has_history'   => false,
        ];
    }

    // ---------------------------------------------------------------
    // Dashboard session (login + short-lived encrypted cache)
    // ---------------------------------------------------------------

    /** @return array{token: string, business: string} */
    private function session(): array
    {
        $cached = Cache::get(self::SESSION_KEY);

        if ($cached) {
            try {
                $data = Crypt::decrypt($cached);

                if (! empty($data['token']) && ! empty($data['business'])) {
                    return $data;
                }
            } catch (\Throwable $e) {
                // Unreadable cache entry: fall through and log in again.
            }
        }

        $data = $this->login();

        Cache::put(self::SESSION_KEY, Crypt::encrypt($data), now()->addMinutes(self::SESSION_MINUTES));

        return $data;
    }

    /** @return array{token: string, business: string} */
    private function login(): array
    {
        if (Cache::has(self::PAUSE_KEY)) {
            throw new \RuntimeException('Carrybee login is paused after a recent failure. It will retry automatically.');
        }

        $loginId  = (string) config('courier-checker.carrybee.phone');
        $password = (string) config('courier-checker.carrybee.password');

        $jar     = new CookieJar();
        $headers = [
            'User-Agent' => self::USER_AGENT,
            'Accept'     => 'application/json',
            'Referer'    => self::DASHBOARD . '/login',
        ];

        // Step 1: CSRF token
        $csrf = Http::withOptions(['cookies' => $jar])
            ->withHeaders($headers)
            ->timeout(20)
            ->get(self::DASHBOARD . '/api/auth/csrf')
            ->json('csrfToken');

        if (! $csrf) {
            throw new \RuntimeException('Carrybee login: could not get a CSRF token.');
        }

        // Step 2: credentials login. Redirects are off so a rejected login
        // (redirect with ?error=...) is visible instead of looking successful.
        $loginResponse = Http::withOptions(['cookies' => $jar, 'allow_redirects' => false])
            ->withHeaders($headers)
            ->timeout(20)
            ->asForm()
            ->post(self::DASHBOARD . '/api/auth/callback/login?', [
                'phone'       => '+88' . preg_replace('/^\+?88/', '', $loginId),
                'password'    => $password,
                'csrfToken'   => $csrf,
                'callbackUrl' => self::DASHBOARD . '/login',
            ]);

        if (str_contains((string) $loginResponse->header('Location'), 'error=')) {
            $this->pauseLogins();

            throw new \RuntimeException('Carrybee rejected the dashboard login. Check CARRYBEE_PHONE / CARRYBEE_PASSWORD.');
        }

        // Step 3: session
        $session  = Http::withOptions(['cookies' => $jar])
            ->withHeaders($headers)
            ->timeout(20)
            ->get(self::DASHBOARD . '/api/auth/session')
            ->json() ?? [];

        $token    = $session['accessToken'] ?? null;
        $business = $session['user']['selectedBusinessId'] ?? null;

        if (! $token || ! $business) {
            $this->pauseLogins();

            throw new \RuntimeException('Carrybee login did not return a usable session.');
        }

        return ['token' => (string) $token, 'business' => (string) $business];
    }

    /** Stops repeated failed logins from hammering Carrybee (and risking a lockout). */
    private function pauseLogins(): void
    {
        Cache::put(self::PAUSE_KEY, true, now()->addMinutes(self::PAUSE_MINUTES));

        Log::warning('Carrybee dashboard login failed; paused for ' . self::PAUSE_MINUTES . ' minutes.');
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }
}
