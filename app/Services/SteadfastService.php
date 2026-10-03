<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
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

        // Steadfast is inconsistent about how it reports success in the body:
        // some endpoints (e.g. /create_order) use a numeric 200, others
        // (e.g. /police_stations) use the string "success". Treat either as OK.
        $bodyStatus  = $body['status'] ?? null;
        $bodyFailed  = $bodyStatus !== null
            && $bodyStatus !== 200
            && $bodyStatus !== '200'
            && $bodyStatus !== 1
            && $bodyStatus !== '1'
            && strtolower((string) $bodyStatus) !== 'success';

        if ($response->status() >= 400 || $bodyFailed) {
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

    // ---------------------------------------------------------------
    // Payouts
    // ---------------------------------------------------------------

    /**
     * One page (10) of payouts, newest first. Each row: payment_id, amount,
     * due_bills, charges, total, status_label, paid_at...
     */
    public function payments(int $page = 1): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        return $this->request('get', '/payments', ['page' => max(1, $page)])['payments'] ?? [];
    }

    /** One payout including its 'consignments' (the parcels it settled). */
    public function payment(string $paymentId): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $body = $this->request('get', '/payments/' . rawurlencode(trim($paymentId)));

        if (empty($body['payment']) || ! is_array($body['payment'])) {
            throw new \RuntimeException("Steadfast: payout {$paymentId} was not found.");
        }

        return $body['payment'];
    }

    // ---------------------------------------------------------------
    // Police stations (Steadfast's only location reference data —
    // there is no separate city/zone/area hierarchy on this courier)
    // ---------------------------------------------------------------

    /**
     * Grouped, cached list of every thana Steadfast delivers to, keyed by
     * district name: ['Dhaka' => ['Dhanmondi', 'Mirpur', ...], ...].
     *
     * Throws on API/network failure — callers must catch and decide on a
     * fallback (e.g. local BdDistrict/BdUpazila tables).
     */
    public function policeStations(): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        return Cache::remember('steadfast_police_stations_grouped', now()->addDay(), function () {
            $body = $this->request('get', '/police_stations');

            return $this->normalizePoliceStations($body);
        });
    }

    /**
     * Force a refresh of the cached police-station list (e.g. from an
     * admin "refresh" button in Settings).
     */
    public function refreshPoliceStations(): array
    {
        Cache::forget('steadfast_police_stations_grouped');

        return $this->policeStations();
    }

    /**
     * Steadfast's confirmed /police_stations shape (verified against a live
     * response): {"status":"success","data":[{"id":..,"name":"<District>",
     * "policestations":[{"id":..,"name":"<Thana>","district_id":..,...}, ...]}]}
     *
     * Each district entry nests its own thana list — there is no flat
     * district_id/thana_name row pair, so this parses the nested shape
     * directly rather than guessing field names.
     */
    private function normalizePoliceStations(array $body): array
    {
        $districts = $body['data'] ?? null;

        if (! is_array($districts) || empty($districts)) {
            throw new \RuntimeException('Steadfast: /police_stations returned an unexpected format (missing "data").');
        }

        $grouped = [];

        foreach ($districts as $district) {
            if (! is_array($district)) {
                continue;
            }

            $districtName = isset($district['name']) ? trim((string) $district['name']) : null;
            $stations     = $district['policestations'] ?? null;

            if (! $districtName || ! is_array($stations)) {
                continue;
            }

            foreach ($stations as $station) {
                if (! is_array($station) || empty($station['name'])) {
                    continue;
                }

                // Steadfast's data has a handful of junk/test entries
                // ("test thana", "Null", "Zone Not Clear") mixed into real
                // districts — skip anything that is clearly a placeholder.
                $thanaName = trim((string) $station['name']);

                if ($thanaName === '' || preg_match('/^(null|test thana|zone not clear)$/i', $thanaName)) {
                    continue;
                }

                $grouped[$districtName][] = $thanaName;
            }
        }

        if (empty($grouped)) {
            throw new \RuntimeException('Steadfast: could not parse any district/thana entries from /police_stations.');
        }

        ksort($grouped);

        foreach ($grouped as &$thanas) {
            $thanas = array_values(array_unique($thanas));
            sort($thanas);
        }

        return $grouped;
    }
}
