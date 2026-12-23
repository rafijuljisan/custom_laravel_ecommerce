<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use App\Support\BdPhone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Customer rating from the Pathao merchant panel (display only).
 * This endpoint is undocumented, so every failure is handled as "not available".
 */
class PathaoRatingService
{
    private const BASE_URL = 'https://merchant.pathao.com/api/v1';

    private const PAUSE_KEY = 'pathao_rating_paused';

    public function isConfigured(): bool
    {
        return app(PathaoService::class)->environment() === 'production'
            && trim((string) Setting::get('pathao_username', '')) !== ''
            && (string) Setting::get('pathao_password', '') !== '';
    }

    public function isPaused(): bool
    {
        return Cache::has(self::PAUSE_KEY);
    }

    /** Looks up the order's phone and saves the result (or the error) on the order. */
    public function checkAndStore(Order $order, bool $fresh = false): void
    {
        try {
            $rating = $this->rating((string) $order->customer_phone, $fresh);
        } catch (\Throwable $e) {
            $order->forceFill(['pathao_check_error' => Str::limit($e->getMessage(), 250, '')])->saveQuietly();

            throw $e;
        }

        $order->forceFill([
            'pathao_rating'      => $rating,
            'pathao_checked_at'  => now(),
            'pathao_check_error' => null,
        ])->saveQuietly();
    }

    /** @return string|null e.g. "excellent_customer". Null = Pathao has no rating. */
    private function rating(string $phone, bool $fresh): ?string
    {
        if (! $this->isConfigured()) {
            throw new \DomainException('Set up Pathao in Production mode to check ratings.');
        }

        $phone = BdPhone::normalize($phone);

        if ($phone === null) {
            throw new \DomainException('Invalid customer phone number.');
        }

        $key = 'pathao_rating_' . hash('sha256', $phone);

        if (! $fresh && is_array($cached = Cache::get($key))) {
            return $cached['rating'];
        }

        $response = $this->lookup($phone, $this->token());

        // An expired token is replaced once.
        if ($this->isUnauthorized($response)) {
            Cache::forget($this->tokenKey());
            $response = $this->lookup($phone, $this->token());
        }

        if (! $response->successful() || $response->json('type') !== 'success') {
            if ($this->isUnauthorized($response) || $response->status() === 429) {
                $this->pause();
            }

            throw new \RuntimeException('Pathao rating is not available (HTTP ' . $response->status() . ').');
        }

        $rating = $response->json('data.customer_rating');
        $rating = is_string($rating) && $rating !== '' ? Str::limit($rating, 50, '') : null;

        Cache::put($key, ['rating' => $rating], now()->addDay());

        return $rating;
    }

    private function lookup(string $phone, string $token): Response
    {
        try {
            return $this->client()->withToken($token)->post(self::BASE_URL . '/user/success', ['phone' => $phone]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Could not reach Pathao.', 0, $e);
        }
    }

    private function token(): string
    {
        $cached = Cache::get($this->tokenKey());

        if ($cached) {
            return Crypt::decryptString($cached);
        }

        try {
            $response = $this->client()->post(self::BASE_URL . '/login', [
                'username' => trim((string) Setting::get('pathao_username', '')),
                'password' => (string) Setting::get('pathao_password', ''),
            ]);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Could not reach Pathao.', 0, $e);
        }

        $token = $response->json('access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            // Repeated bad logins could lock the merchant account.
            $this->pause();

            throw new \RuntimeException('Pathao panel login failed (HTTP ' . $response->status() . ').');
        }

        Cache::put($this->tokenKey(), Crypt::encryptString($token), now()->addHours(6));

        return $token;
    }

    /** Changes with the login details, so an old account's token is never reused. */
    private function tokenKey(): string
    {
        return 'pathao_panel_token_' . hash('sha256', Setting::get('pathao_username', '') . '|' . Setting::get('pathao_password', ''));
    }

    private function isUnauthorized(Response $response): bool
    {
        return $response->status() === 401
            || stripos((string) $response->json('message'), 'unauthorized') !== false;
    }

    private function pause(): void
    {
        Cache::put(self::PAUSE_KEY, true, now()->addHour());
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->asJson()->connectTimeout(5)->timeout(15);
    }
}
