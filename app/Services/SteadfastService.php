<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SteadfastService
{
    // ---------------------------------------------------------------
    // Config helpers (all dynamic, sourced from Settings table)
    // ---------------------------------------------------------------

    protected function baseUrl(): string
    {
        return 'https://portal.packzy.com/api/v1';
    }

    protected function headers(): array
    {
        return [
            'Api-Key'      => Setting::get('steadfast_api_key'),
            'Secret-Key'   => Setting::get('steadfast_secret_key'),
            'Content-Type' => 'application/json',
        ];
    }

    public function isConfigured(): bool
    {
        return (bool) (Setting::get('steadfast_api_key')
            && Setting::get('steadfast_secret_key'));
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

        if ($response->status() >= 400 || (isset($body['status']) && (int) $body['status'] !== 200)) {
            $message = $body['message'] ?? 'Steadfast request failed (' . $response->status() . ')';

            Log::warning('Steadfast API error', ['url' => $url, 'body' => $body]);

            throw new \RuntimeException($message);
        }

        return $body;
    }

    // ---------------------------------------------------------------
    // Orders
    // ---------------------------------------------------------------

    /**
     * @return array The 'consignment' payload from Steadfast's response.
     */
    public function createOrder(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $body = $this->request('post', '/create_order', $payload);

        if (empty($body['consignment'])) {
            throw new \RuntimeException('Steadfast: Booking failed — no consignment returned.');
        }

        return $body['consignment'];
    }

    /**
     * @return array Each item: ['invoice'=>..., 'consignment_id'=>..., 'tracking_code'=>..., 'status'=>'success'|'error', ...]
     */
    public function bulkCreateOrders(array $items): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        if (count($items) > 500) {
            throw new \InvalidArgumentException('Steadfast bulk order supports a maximum of 500 items per request.');
        }

        $body = $this->request('post', '/create_order/bulk-order', [
            'data' => json_encode($items),
        ]);

        return $body['data'] ?? (is_array($body) ? $body : []);
    }

    // ---------------------------------------------------------------
    // Status checks
    // ---------------------------------------------------------------

    public function statusByConsignmentId(string $consignmentId): ?string
    {
        return $this->request('get', "/status_by_cid/{$consignmentId}")['delivery_status'] ?? null;
    }

    public function statusByInvoice(string $invoice): ?string
    {
        return $this->request('get', "/status_by_invoice/{$invoice}")['delivery_status'] ?? null;
    }

    public function statusByTrackingCode(string $trackingCode): ?string
    {
        return $this->request('get', "/status_by_trackingcode/{$trackingCode}")['delivery_status'] ?? null;
    }

    // ---------------------------------------------------------------
    // Balance
    // ---------------------------------------------------------------

    public function getBalance(): int
    {
        return (int) ($this->request('get', '/get_balance')['current_balance'] ?? 0);
    }
}
