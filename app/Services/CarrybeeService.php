<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CarrybeeService
{
    // ---------------------------------------------------------------
    // Config helpers (all dynamic, sourced from Settings table)
    // ---------------------------------------------------------------

    protected function baseUrl(): string
    {
        return Setting::get('carrybee_environment', 'sandbox') === 'production'
            ? 'https://developers.carrybee.com'
            : 'https://sandbox.carrybee.com';
    }

    protected function headers(): array
    {
        return [
            'Client-ID'      => Setting::get('carrybee_client_id'),
            'Client-Secret'  => Setting::get('carrybee_client_secret'),
            'Client-Context' => Setting::get('carrybee_client_context'),
            'Content-Type'   => 'application/json',
        ];
    }

    /**
     * The store to book from. Pass a store ID to override the default one
     * (used by the admin booking modal's store selector).
     */
    public function storeId(?string $override = null): ?string
    {
        return $override ?: Setting::get('carrybee_store_id');
    }

    /**
     * All configured pickup stores, default store first.
     *
     * @return array<int, array{name: string, store_id: string, is_default: bool}>
     */
    public function stores(): array
    {
        $decoded = json_decode((string) Setting::get('carrybee_stores', ''), true);

        $stores = collect(is_array($decoded) ? $decoded : [])
            ->filter(fn ($s) => is_array($s) && ! empty($s['store_id']))
            ->map(fn ($s) => [
                'name'       => trim((string) ($s['name'] ?? '')) ?: (string) $s['store_id'],
                'store_id'   => (string) $s['store_id'],
                'is_default' => ! empty($s['is_default']),
            ])
            ->sortByDesc('is_default')
            ->values()
            ->all();

        // Backward compatibility: a single Store ID saved before multi-store existed.
        if (empty($stores) && $this->storeId()) {
            $stores[] = [
                'name'       => 'Default Store',
                'store_id'   => (string) $this->storeId(),
                'is_default' => true,
            ];
        }

        return $stores;
    }

    public function isConfigured(): bool
    {
        return (bool) (Setting::get('carrybee_client_id')
            && Setting::get('carrybee_client_secret')
            && Setting::get('carrybee_client_context')
            && Setting::get('carrybee_store_id'));
    }

    // ---------------------------------------------------------------
    // Low-level request wrapper
    // ---------------------------------------------------------------

    protected function request(string $method, string $path, array $data = []): array
    {
        $url = $this->baseUrl() . $path;

        $response = Http::withHeaders($this->headers())
            ->timeout(20)
            ->{$method}($url, $data);

        $body = $response->json() ?? [];

        if ($response->status() >= 400 || ($body['error'] ?? false) === true) {
            $message = $body['message'] ?? 'Carrybee request failed (' . $response->status() . ')';

            if (! empty($body['causes'])) {
                $message .= ' — ' . json_encode($body['causes']);
            }

            Log::warning('Carrybee API error', ['url' => $url, 'body' => $body]);

            throw new \RuntimeException($message);
        }

        return $body;
    }

    // ---------------------------------------------------------------
    // Location lookups (for the admin City/Zone/Area picker)
    // ---------------------------------------------------------------

    public function cities(): array
    {
        return $this->request('get', '/api/v2/cities')['data']['cities'] ?? [];
    }

    public function zones(int $cityId): array
    {
        return $this->request('get', "/api/v2/cities/{$cityId}/zones")['data']['zones'] ?? [];
    }

    public function areas(int $cityId, int $zoneId): array
    {
        return $this->request('get', "/api/v2/cities/{$cityId}/zones/{$zoneId}/areas")['data']['areas'] ?? [];
    }

    // ---------------------------------------------------------------
    // Orders
    // ---------------------------------------------------------------

    public function createOrder(array $payload): array
    {
        return $this->request('post', '/api/v2/orders', $payload)['data']['order'] ?? [];
    }

    /**
     * Carrybee's customer-facing tracking page. Unlike Steadfast, Carrybee's
     * createOrder() response does not include a ready-made tracking URL —
     * only the tracking number/consignment ID — so we build it ourselves
     * from their known public tracking URL pattern.
     */
    public function trackingUrl(string $trackingNumber): string
    {
        return 'https://merchant.carrybee.com/order-track/' . $trackingNumber;
    }

    public function orderDetails(string $consignmentId): array
    {
        return $this->request('get', "/api/v2/orders/{$consignmentId}/details")['data'] ?? [];
    }

    public function cancelOrder(string $consignmentId, string $reason): array
    {
        return $this->request('post', "/api/v2/orders/{$consignmentId}/cancel", [
            'cancellation_reason' => $reason,
        ]);
    }

    // ---------------------------------------------------------------
    // Stores
    // ---------------------------------------------------------------

    public function listStores(): array
    {
        return $this->request('get', '/api/v2/stores')['data']['stores'] ?? [];
    }
}
