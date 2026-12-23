<?php

namespace App\Services;

use App\Models\CourierToken;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PathaoService
{
    private const BASE_URLS = [
        'sandbox'    => 'https://courier-api-sandbox.pathao.com',
        'production' => 'https://api-hermes.pathao.com',
    ];

    /** Renew the token when it has less than this many hours left. */
    private const RENEW_BEFORE_HOURS = 6;

    private const LOCATION_CACHE_HOURS = 24;

    private const MAX_STORE_PAGES = 20;

    // ---------------------------------------------------------------
    // Configuration
    // ---------------------------------------------------------------

    public function environment(): string
    {
        return Setting::get('pathao_environment', 'sandbox') === 'production' ? 'production' : 'sandbox';
    }

    public function isConfigured(): bool
    {
        foreach ($this->credentials() as $value) {
            if ($value === '') {
                return false;
            }
        }

        return true;
    }

    /** @return array{client_id: string, client_secret: string, username: string, password: string} */
    private function credentials(): array
    {
        return [
            'client_id'     => trim((string) Setting::get('pathao_client_id', '')),
            'client_secret' => trim((string) Setting::get('pathao_client_secret', '')),
            'username'      => trim((string) Setting::get('pathao_username', '')),
            'password'      => (string) Setting::get('pathao_password', ''),
        ];
    }

    private function baseUrl(): string
    {
        return self::BASE_URLS[$this->environment()];
    }

    /** Changes whenever the account or environment changes, so an old token is never reused. */
    private function fingerprint(): string
    {
        return hash('sha256', $this->environment() . '|' . implode('|', $this->credentials()));
    }

    // ---------------------------------------------------------------
    // Access token
    // ---------------------------------------------------------------

    /**
     * Returns a usable access token.
     *
     * @param string|null $rejected A token Pathao just refused, which must be replaced.
     */
    public function token(?string $rejected = null): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Pathao is not configured. Add the API credentials in Settings → Courier.');
        }

        // The lock stops parallel requests or queue workers from issuing tokens at the same time.
        return Cache::lock('pathao_token', 45)->block(15, function () use ($rejected) {
            $stored      = CourierToken::where('courier', 'pathao')->first();
            $fingerprint = $this->fingerprint();
            $sameAccount = $stored && hash_equals($stored->fingerprint, $fingerprint);

            if (
                $sameAccount
                && $stored->access_token !== $rejected
                && $stored->expires_at?->gt(now()->addHours(self::RENEW_BEFORE_HOURS))
            ) {
                return $stored->access_token;
            }

            $data = null;

            if ($sameAccount && $stored->refresh_token) {
                try {
                    $data = $this->issueToken([
                        'grant_type'    => 'refresh_token',
                        'refresh_token' => $stored->refresh_token,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('Pathao token refresh failed, using password grant: ' . $e->getMessage());
                }
            }

            if (! $data) {
                $credentials = $this->credentials();

                $data = $this->issueToken([
                    'grant_type' => 'password',
                    'username'   => $credentials['username'],
                    'password'   => $credentials['password'],
                ]);
            }

            CourierToken::updateOrCreate(
                ['courier' => 'pathao'],
                [
                    'fingerprint'   => $fingerprint,
                    'access_token'  => $data['access_token'],
                    'refresh_token' => $data['refresh_token'] ?? null,
                    'expires_at'    => now()->addSeconds((int) ($data['expires_in'] ?? 3600)),
                ]
            );

            return $data['access_token'];
        });
    }

    private function issueToken(array $grant): array
    {
        $credentials = $this->credentials();

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->connectTimeout(10)
                ->timeout(20)
                ->post($this->baseUrl() . '/aladdin/api/v1/issue-token', [
                    'client_id'     => $credentials['client_id'],
                    'client_secret' => $credentials['client_secret'],
                ] + $grant);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Could not reach Pathao: ' . $e->getMessage(), 0, $e);
        }

        if ($response->failed() || ! $response->json('access_token')) {
            throw new \RuntimeException('Pathao login failed: ' . $this->errorMessage($response));
        }

        return $response->json();
    }

    // ---------------------------------------------------------------
    // Request wrapper
    // ---------------------------------------------------------------

    private function request(string $method, string $path, array $data = []): array
    {
        $token    = $this->token();
        $response = $this->send($token, $method, $path, $data);

        // Only a rejected token is retried. Timeouts are not, so an order is never created twice.
        if ($response->status() === 401) {
            $response = $this->send($this->token($token), $method, $path, $data);
        }

        if ($response->failed() || $response->json('type') === 'error') {
            $message = $this->errorMessage($response);

            Log::warning('Pathao API error', [
                'path'   => $path,
                'status' => $response->status(),
                'error'  => $message,
            ]);

            throw new \RuntimeException('Pathao: ' . $message);
        }

        return $response->json() ?? [];
    }

    private function send(string $token, string $method, string $path, array $data): Response
    {
        $client = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(30);

        $url = $this->baseUrl() . $path;

        try {
            return $method === 'post' ? $client->post($url, $data) : $client->get($url, $data ?: null);
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Could not reach Pathao: ' . $e->getMessage(), 0, $e);
        }
    }

    private function errorMessage(Response $response): string
    {
        $message = (string) ($response->json('message') ?: 'Request failed (' . $response->status() . ')');
        $errors  = $response->json('errors');

        if (is_array($errors) && $errors !== []) {
            $message .= ' — ' . collect($errors)->flatten()->filter(fn ($e) => is_scalar($e))->implode(' ');
        }

        return $message;
    }

    // ---------------------------------------------------------------
    // Stores
    // ---------------------------------------------------------------

    /** Active stores, fetched live from Pathao. */
    public function fetchStores(): array
    {
        $stores = [];
        $page   = 1;

        do {
            $data = $this->request('get', '/aladdin/api/v1/stores', ['page' => $page])['data'] ?? [];

            foreach ($data['data'] ?? [] as $row) {
                if (empty($row['store_id']) || (int) ($row['is_active'] ?? 0) !== 1) {
                    continue;
                }

                $stores[] = [
                    'store_id'   => (string) $row['store_id'],
                    'name'       => trim((string) ($row['store_name'] ?? '')) ?: (string) $row['store_id'],
                    'address'    => (string) ($row['store_address'] ?? ''),
                    'is_default' => (bool) ($row['is_default_store'] ?? false),
                ];
            }

            $lastPage = (int) ($data['last_page'] ?? 1);
        } while (++$page <= min($lastPage, self::MAX_STORE_PAGES));

        return $stores;
    }

    /** Stores saved in Settings, your chosen default first. */
    public function stores(): array
    {
        $decoded = json_decode((string) Setting::get('pathao_stores', ''), true);
        $default = (string) Setting::get('pathao_store_id', '');

        return collect(is_array($decoded) ? $decoded : [])
            ->map(fn ($s) => array_merge($s, ['is_default' => (string) $s['store_id'] === $default]))
            ->sortByDesc('is_default')
            ->values()
            ->all();
    }

    // ---------------------------------------------------------------
    // Locations
    // ---------------------------------------------------------------

    /** @return array<int, array{id: int, name: string}> */
    public function cities(): array
    {
        return $this->locations('cities', '/aladdin/api/v1/city-list', 'city');
    }

    /** @return array<int, array{id: int, name: string}> */
    public function zones(int $cityId): array
    {
        return $this->locations("zones_{$cityId}", "/aladdin/api/v1/cities/{$cityId}/zone-list", 'zone');
    }

    /** @return array<int, array{id: int, name: string}> */
    public function areas(int $zoneId): array
    {
        return $this->locations("areas_{$zoneId}", "/aladdin/api/v1/zones/{$zoneId}/area-list", 'area');
    }

    private function locations(string $cacheKey, string $path, string $prefix): array
    {
        $key = 'pathao_' . $this->environment() . '_' . $cacheKey;

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $rows = $this->request('get', $path)['data']['data'] ?? [];

        $list = collect($rows)
            ->map(fn ($r) => [
                'id'   => (int) ($r["{$prefix}_id"] ?? 0),
                'name' => trim((string) ($r["{$prefix}_name"] ?? '')),
            ])
            ->filter(fn ($r) => $r['id'] > 0 && $r['name'] !== '')
            ->values()
            ->all();

        // Empty results are not cached, so a temporary problem does not stick for a day.
        if ($list !== []) {
            Cache::put($key, $list, now()->addHours(self::LOCATION_CACHE_HOURS));
        }

        return $list;
    }

    // ---------------------------------------------------------------
    // Price and orders
    // ---------------------------------------------------------------

    public function pricePlan(array $payload): array
    {
        return $this->request('post', '/aladdin/api/v1/merchant/price-plan', $payload)['data'] ?? [];
    }

    public function createOrder(array $payload): array
    {
        $data = $this->request('post', '/aladdin/api/v1/orders', $payload)['data'] ?? [];

        if (empty($data['consignment_id'])) {
            throw new \RuntimeException('Pathao: no consignment ID was returned. Check the Pathao panel before booking again.');
        }

        return $data;
    }

    public function orderInfo(string $consignmentId): array
    {
        return $this->request('get', '/aladdin/api/v1/orders/' . rawurlencode($consignmentId) . '/info')['data'] ?? [];
    }

    public function trackingUrl(string $consignmentId, string $phone): string
    {
        return 'https://merchant.pathao.com/tracking?' . http_build_query([
            'consignment_id' => $consignmentId,
            'phone'          => $phone,
        ]);
    }
}
