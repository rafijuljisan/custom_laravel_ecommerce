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
            $fieldErrors = collect($body['errors'] ?? [])->flatten()->filter()->implode(' ');

            $message = $fieldErrors !== ''
                ? $fieldErrors
                : ($body['message']
                    ?? $body['error']
                    ?? 'Steadfast request failed (' . ($bodyStatus ?? $response->status()) . ')');

            Log::warning('Steadfast API error', ['url' => $url, 'body' => $body]);

            // The HTTP status goes in as the exception code so callers can tell 401/429 apart.
            throw new \RuntimeException($message, $response->status());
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

    /**
     * Diagnostic: the full raw body of every status endpoint, so we can see whether
     * Steadfast returns a public tracking link anywhere. Each call is isolated.
     *
     * @return array<string, mixed>
     */
    public function inspectStatusEndpoints(string $consignmentId, string $invoice, string $trackingCode): array
    {
        $calls = [
            'status_by_cid'          => "/status_by_cid/{$consignmentId}",
            'status_by_invoice'      => "/status_by_invoice/{$invoice}",
            'status_by_trackingcode' => "/status_by_trackingcode/{$trackingCode}",
        ];

        $out = [];

        foreach ($calls as $label => $path) {
            try {
                $out[$label] = $this->request('get', $path);
            } catch (\Throwable $e) {
                $out[$label] = ['error' => $e->getMessage()];
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------
    // Balance
    // ---------------------------------------------------------------

    public function getBalance(): float
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $body = $this->request('get', '/get_balance');

        if (! array_key_exists('current_balance', $body) || ! is_numeric($body['current_balance'])) {
            throw new \RuntimeException('Steadfast returned an invalid balance response (missing numeric current_balance).');
        }

        return round((float) $body['current_balance'], 2);
    }

    // ---------------------------------------------------------------
    // Customer courier history (Steadfast /fraud_check/{phone})
    // ---------------------------------------------------------------

    /**
     * Uses Steadfast's /fraud_check/score/{phone}. The old /fraud_check/{phone}
     * endpoint stopped returning counts on 27 Sep 2026 (always 0).
     *
     * @return array{
     *   score: ?float, level: ?string, delivery_ratio: ?float, cancellation_ratio: ?float,
     *   has_history: bool,
     *   return_ratio: ?float, total_reports: int, doubtful_reports: bool,
     *   volume_band: ?string, volume_range: ?string, fraud_categories: array, reasons: array
     * }
     */
    public function fraudCheck(string $phone): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $phone = $this->normalizeBdPhone($phone);

        if (! preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            throw new \InvalidArgumentException('Invalid Bangladeshi phone number.');
        }

        // Steadfast's docs show "Total_parcels" (capital T) but the other keys
        // lowercase — normalise every key so either casing parses.
        $body = array_change_key_case(
            $this->request('get', '/fraud_check/score/' . $phone),
            CASE_LOWER
        );

        Log::debug('Steadfast fraud_check/score response', ['phone' => $phone, 'body' => $body]);

        // Never turn a missing field into a fake 0 — fail loudly instead.
        // A key that is present but null is NOT an error: Steadfast sends null
        // ratios for customers with no courier history yet (volume_band "none").
        foreach (['delivery_ratio', 'cancellation_ratio'] as $key) {
            if (! array_key_exists($key, $body)) {
                throw new \RuntimeException(
                    'Steadfast: /fraud_check/score response is missing "' . $key . '". Keys received: '
                    . implode(', ', array_keys($body))
                );
            }

            if ($body[$key] !== null && ! is_numeric($body[$key])) {
                throw new \RuntimeException(
                    'Steadfast: /fraud_check/score returned an unexpected value for "' . $key . '".'
                );
            }
        }

        $num = fn ($v) => is_numeric($v) ? (float) $v : null;

        $deliveryRatio     = $num($body['delivery_ratio']);
        $cancellationRatio = $num($body['cancellation_ratio']);

        return [
            'score'              => $num($body['score'] ?? null),
            'level'              => isset($body['level']) ? (string) $body['level'] : null,
            'delivery_ratio'     => $deliveryRatio,
            'cancellation_ratio' => $cancellationRatio,
            // false = Steadfast has no parcels on record for this number (new customer).
            'has_history'        => $deliveryRatio !== null || $cancellationRatio !== null,
            'return_ratio'       => $num($body['return_ratio'] ?? null),
            'total_reports'      => (int) ($body['total_reports'] ?? 0),
            'doubtful_reports'   => (bool) ($body['doubtful_reports'] ?? false),
            // Null unless Steadfast shows exact counts (only while you book regularly). Null = not shown, not 0.
            'delivered_count'    => isset($body['delivered_count']) && is_numeric($body['delivered_count']) ? (int) $body['delivered_count'] : null,
            'cancelled_count'    => isset($body['cancelled_count']) && is_numeric($body['cancelled_count']) ? (int) $body['cancelled_count'] : null,
            'volume_band'        => isset($body['volume_band']) ? (string) $body['volume_band'] : null,
            'volume_range'       => isset($body['volume_range']) ? (string) $body['volume_range'] : null,
            // Keep the keys: the API sends code => times reported (e.g. {"no_response": 3}).
            'fraud_categories'   => is_array($body['fraud_categories'] ?? null) ? $body['fraud_categories'] : [],
            'reasons'            => is_array($body['reasons'] ?? null) ? array_values($body['reasons']) : [],
        ];
    }

    /**
     * The only way to look up customer history. One request per phone at a time,
     * results cached for 6 hours, failures for 5 minutes.
     * $fresh skips both caches, but never the 401/429 pause.
     */
    public function history(string $phone, bool $fresh = false): array
    {
        $phone    = $this->normalizeBdPhone($phone);
        $key      = 'steadfast_fraud_score:' . $phone;
        $errorKey = $key . ':error';

        return Cache::lock($key . ':lock', 30)->block(25, function () use ($phone, $key, $errorKey, $fresh) {
            if (! $fresh) {
                $cached = Cache::get($key);

                if (is_array($cached)) {
                    return $cached;
                }

                if ($error = Cache::get($errorKey)) {
                    throw new \RuntimeException($error['message'], $error['code']);
                }
            }

            if (Cache::has('steadfast_history_check_paused')) {
                throw new \RuntimeException('Steadfast history checks are paused. Try again later.', 429);
            }

            Log::info('Steadfast history lookup sent', ['phone' => $phone]);

            try {
                $result = $this->fraudCheck($phone);
            } catch (\Throwable $e) {
                if (in_array($e->getCode(), [401, 429], true)) {
                    Cache::put('steadfast_history_check_paused', true, now()->addMinutes(60));
                }

                Cache::put($errorKey, ['message' => $e->getMessage(), 'code' => (int) $e->getCode()], now()->addMinutes(5));

                throw $e;
            }

            Cache::put($key, $result, now()->addHours(6));
            Cache::forget($errorKey);

            return $result;
        });
    }

    /**
     * Runs the check for an order's phone number and saves the result on the
     * order. On failure the error is saved too (so the UI can show it) and the
     * exception is re-thrown for the caller to handle.
     *
     * @return array Same shape as fraudCheck().
     */
    public function checkAndStore(\App\Models\Order $order, bool $fresh = false): array
    {
        try {
            if (! $order->customer_phone) {
                throw new \RuntimeException('This order has no phone number.');
            }

            $result = $this->history((string) $order->customer_phone, $fresh);
        } catch (\Throwable $e) {
            $order->update([
                'steadfast_check_error' => \Illuminate\Support\Str::limit($e->getMessage(), 250, '…'),
            ]);

            throw $e;
        }

        $order->update([
            'steadfast_check_data'  => $result,
            'steadfast_checked_at'  => now(),
            'steadfast_check_error' => null,
        ]);

        return $result;
    }

    private function normalizeBdPhone(string $phone): string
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

    // ---------------------------------------------------------------
    // Returns
    // ---------------------------------------------------------------

    /**
     * Request helper for the Returns endpoints. Their bodies carry a "status"
     * field ("pending", "approved", ...) which request() would misread as a
     * failure, so these calls only look at the HTTP status.
     */
    protected function returnsRequest(string $method, string $path, array $data = []): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $response = Http::withHeaders($this->headers())
            ->timeout(20)
            ->{$method}($this->baseUrl() . $path, $data);

        $body = $response->json() ?? [];

        if ($response->status() === 422) {
            $errors = collect($body['errors'] ?? [])->flatten()->implode(' ');

            throw new \RuntimeException(
                $errors !== '' ? $errors : ($body['message'] ?? 'Steadfast refused the return request.'),
                422
            );
        }

        if (! $response->successful()) {
            Log::warning('Steadfast returns API error', ['path' => $path, 'status' => $response->status(), 'body' => $body]);

            throw new \RuntimeException(
                $body['message'] ?? $body['error'] ?? 'Steadfast returns request failed (' . $response->status() . ')',
                $response->status()
            );
        }

        return $body;
    }

    /**
     * POST /create_return_request. Steadfast refuses (422) a parcel that is
     * already delivered, already coming back, or has an open request.
     */
    public function createReturnRequest(int|string $consignmentId, ?string $reason = null): array
    {
        $payload = ['consignment_id' => (int) $consignmentId];

        $reason = $reason !== null ? trim($reason) : '';

        if ($reason !== '') {
            $payload['reason'] = mb_substr($reason, 0, 500);
        }

        return $this->returnsRequest('post', '/create_return_request', $payload);
    }

    /** One page (10) of return requests, newest first. */
    public function returnRequests(int $page = 1): array
    {
        $body = $this->returnsRequest('get', '/get_return_requests', ['page' => max(1, $page)]);

        $rows = $body['data'] ?? $body;

        return is_array($rows) && array_is_list($rows) ? $rows : [];
    }

    /** One return request, with the parcel it is about. */
    public function returnRequest(int $id): array
    {
        return $this->returnsRequest('get', '/get_return_request/' . $id);
    }

    /**
     * Newest return request for a consignment. The API has no filter, so this
     * scans the newest pages (default 3 = last 30 requests).
     */
    public function findReturnRequestByConsignment(int|string $consignmentId, int $maxPages = 3): ?array
    {
        for ($page = 1; $page <= $maxPages; $page++) {
            $rows = $this->returnRequests($page);

            if (empty($rows)) {
                break;
            }

            foreach ($rows as $row) {
                $rowConsignment = $row['consignment_id'] ?? ($row['consignment']['consignment_id'] ?? null);

                if ($rowConsignment !== null && (string) $rowConsignment === (string) $consignmentId) {
                    return $row;
                }
            }

            if (count($rows) < 10) {
                break;
            }
        }

        return null;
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

        $numericId = preg_replace('/\\D+/', '', trim($paymentId));

        if ($numericId === '') {
            throw new \InvalidArgumentException('Enter a valid numeric Steadfast payout ID.');
        }

        $body = $this->request('get', '/payments/' . $numericId);

        if (empty($body['payment']) || ! is_array($body['payment'])) {
            throw new \RuntimeException("Steadfast: payout {$paymentId} was not found.");
        }

        return $body['payment'];
    }

    // ---------------------------------------------------------------
    // Pickup requests
    // ---------------------------------------------------------------

    /**
     * Ask Steadfast for a rider to collect parcels (POST /create_pickup_request).
     *
     * A 409 (a pickup is already pending for this address) is NOT an error:
     * it returns ['created' => false, 'already_pending' => true].
     *
     * @return array{created: bool, already_pending: bool, data: ?array}
     */
    public function requestPickup(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        $response = Http::withHeaders($this->headers())
            ->timeout(20)
            ->post($this->baseUrl() . '/create_pickup_request', $payload);

        $body = $response->json() ?? [];

        if ($response->status() === 409) {
            return ['created' => false, 'already_pending' => true, 'data' => null];
        }

        if ($response->status() === 422) {
            $errors = collect($body['errors'] ?? [])->flatten()->implode(' ');

            throw new \RuntimeException(
                $errors !== '' ? $errors : ($body['message'] ?? 'Steadfast rejected the pickup request.')
            );
        }

        if (! $response->successful()) {
            Log::warning('Steadfast pickup request failed', ['status' => $response->status(), 'body' => $body]);

            throw new \RuntimeException(
                $body['message'] ?? $body['error'] ?? 'Steadfast pickup request failed (' . $response->status() . ')'
            );
        }

        return ['created' => true, 'already_pending' => false, 'data' => $body['data'] ?? []];
    }

    /**
     * Cached thana list WITH ids, grouped by district:
     * ['Dhaka' => [['id' => 17, 'name' => 'Dhanmondi'], ...], ...]
     *
     * policeStations() drops the ids, but /create_pickup_request needs
     * police_station_id, so this keeps them (separate cache key).
     */
    public function policeStationOptions(): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Steadfast is not configured yet. Add your API credentials in Settings.');
        }

        return Cache::remember('steadfast_police_station_options_v2', now()->addDay(), function () {
            $body    = $this->request('get', '/police_stations');
            $options = [];

            foreach (($body['data'] ?? []) as $district) {
                if (! is_array($district)) {
                    continue;
                }

                $districtName = trim((string) ($district['name'] ?? ''));
                $stations     = $district['policestations'] ?? null;

                if ($districtName === '' || ! is_array($stations)) {
                    continue;
                }

                foreach ($stations as $station) {
                    if (! is_array($station) || empty($station['id']) || empty($station['name'])) {
                        continue;
                    }

                    $thanaName = trim((string) $station['name']);

                    if ($thanaName === '' || preg_match('/^(null|test thana|zone not clear)$/i', $thanaName)) {
                        continue;
                    }

                    $options[$districtName][] = [
                        'id'          => (int) $station['id'],
                        'name'        => $thanaName,
                        'district_id' => (int) ($station['district_id'] ?? $district['id'] ?? 0),
                    ];
                }
            }

            if (empty($options)) {
                throw new \RuntimeException('Steadfast: could not parse any thana entries from /police_stations.');
            }

            ksort($options);

            foreach ($options as &$stations) {
                usort($stations, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
            }
            unset($stations);

            return $options;
        });
    }

    /**
     * Resolve a picked District + Thana (names from the live list) to Steadfast IDs.
     * Returns null when the pair is not in the current list (never guess).
     *
     * @return array{district_id: int, police_station_id: int}|null
     */
    public function resolvePoliceStation(string $districtName, string $thanaName): ?array
    {
        foreach ($this->policeStationOptions()[$districtName] ?? [] as $station) {
            if (strcasecmp($station['name'], trim($thanaName)) === 0) {
                return [
                    'district_id'       => $station['district_id'],
                    'police_station_id' => $station['id'],
                ];
            }
        }

        return null;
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
