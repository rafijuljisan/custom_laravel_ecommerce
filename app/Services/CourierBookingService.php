<?php

namespace App\Services;

use App\Exceptions\CourierBookingException;
use App\Models\BdDistrict;
use App\Models\BdUpazila;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Courier booking + status sync for the mobile API.
 *
 * Mirrors Livewire OrderShow::bookShipment() / syncCourierStatus() rules:
 * double-booking guard, Steadfast thana re-validation, Carrybee store and
 * weight validation, status history entry, status -> processing.
 */
class CourierBookingService
{
    public const SUPPORTED_COURIERS = ['steadfast', 'carrybee', 'pathao', 'redx'];

    public const CARRYBEE_MIN_GRAMS = 1;
    public const CARRYBEE_MAX_GRAMS = 25000;

    // ---------------------------------------------------------------
    // Booking screen payload
    // ---------------------------------------------------------------

    /**
     * Everything the app needs to render the booking screen in one call.
     * If the order is already booked, only the booking summary is returned
     * (no external courier API calls).
     */
    public function options(Order $order): array
    {
        $order->loadMissing('items.product');

        $isCod = $order->payment_method === 'cod';

        $data = [
            'booked'  => (bool) $order->courier,
            'courier' => $order->courier ? [
                'name'            => $order->courier,
                'consignment_id'  => $order->consignment_id,
                'tracking_number' => $order->tracking_number,
                'tracking_url'    => $order->tracking_url,
                'status'          => $order->courier_status,
                'latest_tracking' => $order->trackingEvents()->latest('event_at')->first()?->message,
            ] : null,
            'couriers' => [
                ['key' => 'steadfast', 'label' => 'Steadfast'],
                ['key' => 'carrybee',  'label' => 'Carrybee'],
                ['key' => 'pathao',    'label' => 'Pathao'],
                ['key' => 'redx',      'label' => 'RedX'],
            ],
            'destination' => [
                'name'       => $order->customer_name,
                'phone'      => $order->customer_phone,
                'address'    => collect([$order->shipping_address, $order->city, $order->postal_code])
                    ->filter()->implode(', '),
                'payment'    => $isCod ? 'cod' : 'prepaid',
                'cod_amount' => $isCod ? (float) $order->total : 0.0,
            ],
            'suggested_weight_grams' => (int) $order->calculateParcelWeightGrams(),
            'courier_note' => [
                'note'      => (string) $order->notes,
                'rule_note' => $order->productCourierNote(),
            ],
            'weight_missing'         => $order->items->contains(fn ($i) => empty($i->product?->weight_grams)),
            'limits' => [
                'weight_min_grams' => self::CARRYBEE_MIN_GRAMS,
                'weight_max_grams' => self::CARRYBEE_MAX_GRAMS,
            ],
            'steadfast' => null,
            'carrybee'  => null,
            'warnings'  => [],
        ];

        if ($order->courier) {
            return $data;
        }

        $data['pathao'] = ['stores' => app(PathaoService::class)->stores()];

        // Steadfast: one grouped list (district -> thanas).
        $locations = $this->steadfastLocations();

        $data['steadfast'] = [
            'using_fallback' => $locations['using_fallback'],
            'districts'      => collect($locations['grouped'])
                ->map(fn ($thanas, $district) => ['name' => $district, 'thanas' => array_values($thanas)])
                ->values()
                ->all(),
        ];

        if ($locations['using_fallback']) {
            $data['warnings'][] = "Couldn't reach Steadfast's live district/thana list. Showing local reference data, which may not exactly match Steadfast's coverage.";
        }

        // Carrybee: stores + cities up front, zones/areas load lazily.
        $stores = $this->carrybeeStores();

        if (empty($stores)) {
            $data['warnings'][] = 'No Carrybee store configured. Add one in Settings → Courier.';
        }

        $cities = [];

        try {
            $cities = $this->carrybeeCities();
        } catch (CourierBookingException $e) {
            $data['warnings'][] = "Couldn't load Carrybee cities. Check your Carrybee credentials in Settings → Courier.";
        }

        $data['carrybee'] = [
            'stores'           => $stores,
            'default_store_id' => $stores[0]['store_id'] ?? null,
            'cities'           => $cities,
            'delivery_types'   => [
                ['id' => 1, 'label' => 'Normal'],
                ['id' => 2, 'label' => 'Express'],
            ],
        ];

        return $data;
    }

    // ---------------------------------------------------------------
    // Location lookups
    // ---------------------------------------------------------------

    /**
     * Steadfast's live district/thana list (cached inside the service), with
     * the same local BdDistrict/BdUpazila fallback the web page uses.
     *
     * @return array{grouped: array<string, array<int, string>>, using_fallback: bool}
     */
    public function steadfastLocations(): array
    {
        try {
            return [
                'grouped'        => app(CourierService::class)->steadfast()->policeStations(),
                'using_fallback' => false,
            ];
        } catch (\Throwable $e) {
            Log::warning('Steadfast police_stations unavailable, using local fallback: ' . $e->getMessage());

            $grouped = [];

            foreach (BdDistrict::orderBy('name')->get(['id', 'name']) as $district) {
                $grouped[$district->name] = BdUpazila::where('district_id', $district->id)
                    ->orderBy('name')
                    ->pluck('name')
                    ->all();
            }

            return ['grouped' => $grouped, 'using_fallback' => true];
        }
    }

    /** Ordered default-first by CarrybeeService. Empty when unconfigured. */
    public function carrybeeStores(): array
    {
        try {
            return array_values(app(CarrybeeService::class)->stores());
        } catch (\Throwable $e) {
            Log::warning('Could not read Carrybee stores: ' . $e->getMessage());

            return [];
        }
    }

    public function carrybeeCities(): array
    {
        try {
            return array_values(app(CarrybeeService::class)->cities());
        } catch (\Throwable $e) {
            Log::warning('Could not load Carrybee cities: ' . $e->getMessage());

            throw new CourierBookingException('Could not load Carrybee cities: ' . $e->getMessage(), 502);
        }
    }

    public function carrybeeZones(int $cityId): array
    {
        try {
            return array_values(app(CarrybeeService::class)->zones($cityId));
        } catch (\Throwable $e) {
            Log::warning('Could not load Carrybee zones: ' . $e->getMessage());

            throw new CourierBookingException('Could not load Carrybee zones: ' . $e->getMessage(), 502);
        }
    }

    public function carrybeeAreas(int $cityId, int $zoneId): array
    {
        try {
            return array_values(app(CarrybeeService::class)->areas($cityId, $zoneId));
        } catch (\Throwable $e) {
            Log::warning('Could not load Carrybee areas: ' . $e->getMessage());

            throw new CourierBookingException('Could not load Carrybee areas: ' . $e->getMessage(), 502);
        }
    }

    // ---------------------------------------------------------------
    // Booking
    // ---------------------------------------------------------------

    /**
     * Book a shipment. $input is already shape-validated by the controller;
     * this method enforces the business rules against live courier data.
     *
     * @throws CourierBookingException
     * @throws ValidationException
     */
    public function book(Order $order, array $input, string $via = 'mobile app'): Order
    {
        $courierKey = $input['courier'];

        // Fast, friendly pre-check (the authoritative check is under the lock below).
        if ($order->courier) {
            throw $this->alreadyBooked($order);
        }

        if ($order->isDirectDelivery()) {
            throw new CourierBookingException('This order is set to Direct Delivery. Undo it first to book a courier.', 422);
        }

        // Phone guard: auto-correct fixable numbers, block unfixable ones.
        $cleanPhone = \App\Support\BdPhone::normalize($order->customer_phone);

        if ($cleanPhone === null) {
            throw new CourierBookingException(
                'The customer phone "' . ($order->customer_phone ?: 'empty') . '" is invalid. Use an 11-digit mobile number like 01712345678, then book again.',
                422
            );
        }

        if ($cleanPhone !== $order->customer_phone) {
            $order->update(['customer_phone' => $cleanPhone]);
        }

        // Sent by the app only when staff changed the note.
        if (array_key_exists('courier_note', $input)) {
            $note = trim((string) $input['courier_note']);
            $order->update(['notes' => $note !== '' ? $note : null]);
        }

        // Pathao runs outside a DB transaction, as on web: its duplicate-booking
        // claim must not be rolled back when Pathao does not reply.
        if ($courierKey === 'pathao') {
            return $this->bookPathao($order, $input);
        }

        $options   = [];
        $storeName = null;

        if ($courierKey === 'carrybee') {
            [$options, $storeName] = $this->buildCarrybeeOptions($order, $input);
        }

        if ($courierKey === 'steadfast') {
            $options = $this->buildSteadfastOptions($input);
        }

        try {
            return DB::transaction(function () use ($order, $courierKey, $options, $storeName, $via) {
                // Row lock: a double-tap / second device waits here, then sees
                // the courier column and exits instead of booking twice.
                $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);

                if ($locked->courier) {
                    throw $this->alreadyBooked($locked);
                }

                if ($locked->isDirectDelivery()) {
                    throw new CourierBookingException('This order is set to Direct Delivery. Undo it first to book a courier.', 422);
                }

                $result = app(CourierService::class)->book($locked, $courierKey, $options);

                $locked->update([
                    'courier'         => $result['courier'],
                    'consignment_id'  => $result['consignment_id'],
                    'tracking_number' => $result['tracking_number'],
                    'tracking_url'    => $result['tracking_url'] ?? null,
                    'courier_status'  => $result['courier_status'] ?? null,
                    'courier_delivery_fee' => $result['delivery_fee'] ?? null,
                    'courier_cod_fee'      => $result['cod_fee'] ?? null,
                    'status'          => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $locked->id,
                    'status'     => 'processing',
                    'note'       => ucfirst($result['courier']) . ' shipment booked via ' . $via . '. Consignment: '
                        . $result['consignment_id'] . ($storeName ? " (Store: {$storeName})" : ''),
                    'created_at' => now(),
                ]);

                return $locked;
            });
        } catch (CourierBookingException|ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Courier booking failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            throw new CourierBookingException('Booking failed: ' . $e->getMessage(), 422);
        }
    }

    private function bookPathao(Order $order, array $input): Order
    {
        $options = array_filter(\Illuminate\Support\Arr::only($input, [
            'store_id', 'city_id', 'zone_id', 'area_id', 'delivery_type',
            'item_type', 'weight_grams', 'special_instruction',
        ]));

        try {
            $result = app(CourierService::class)->book($order, 'pathao', $options);
        } catch (\Throwable $e) {
            Log::error('Pathao booking failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            throw new CourierBookingException('Booking failed: ' . $e->getMessage(), 422);
        }

        try {
            DB::transaction(function () use ($order, $result) {
                $order->update([
                    'courier'              => $result['courier'],
                    'consignment_id'       => $result['consignment_id'],
                    'tracking_number'      => $result['tracking_number'],
                    'tracking_url'         => $result['tracking_url'],
                    'courier_status'       => $result['courier_status'],
                    'courier_delivery_fee' => $result['delivery_fee'],
                    'status'               => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => 'processing',
                    'note'       => 'Pathao shipment booked via mobile app. Consignment: ' . $result['consignment_id'],
                    'created_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Pathao parcel created but not saved', [
                'order'          => $order->id,
                'consignment_id' => $result['consignment_id'],
                'error'          => $e->getMessage(),
            ]);

            throw new CourierBookingException(
                'Parcel ' . $result['consignment_id'] . ' was created at Pathao but not saved here. Do not book again.',
                500
            );
        }

        return $order;
    }

    private function buildSteadfastOptions(array $input): array
    {
        $district = trim((string) ($input['district_name'] ?? ''));
        $thana    = trim((string) ($input['thana_name'] ?? ''));

        // Re-validate against the current list; never trust client state.
        $thanas = $this->steadfastLocations()['grouped'][$district] ?? [];

        if (! in_array($thana, $thanas, true)) {
            throw ValidationException::withMessages([
                'thana_name' => 'That thana is not valid for the selected district. Please reselect.',
            ]);
        }

        return [
            'district_name' => $district,
            'upazila_name'  => $thana,
        ];
    }

    /**
     * @return array{0: array, 1: string} [courier options, store name]
     */
    private function buildCarrybeeOptions(Order $order, array $input): array
    {
        $cityId = (int) $input['city_id'];
        $zoneId = (int) $input['zone_id'];
        $areaId = ! empty($input['area_id']) ? (int) $input['area_id'] : null;

        // Store must still exist in Settings; nothing chosen -> default store.
        $stores = collect($this->carrybeeStores());

        if ($stores->isEmpty()) {
            throw ValidationException::withMessages([
                'store_id' => 'No Carrybee pickup store is configured. Add one in Settings → Courier.',
            ]);
        }

        $store = empty($input['store_id'])
            ? $stores->first()
            : $stores->firstWhere('store_id', (string) $input['store_id']);

        if (! $store) {
            throw ValidationException::withMessages([
                'store_id' => 'Select a valid Carrybee pickup store.',
            ]);
        }

        // Weight: explicit value, else the auto-calculated parcel weight.
        $weight = (int) ($input['weight_grams'] ?? $order->calculateParcelWeightGrams());

        if ($weight < self::CARRYBEE_MIN_GRAMS || $weight > self::CARRYBEE_MAX_GRAMS) {
            throw ValidationException::withMessages([
                'weight_grams' => 'Parcel weight must be between ' . self::CARRYBEE_MIN_GRAMS
                    . ' and ' . number_format(self::CARRYBEE_MAX_GRAMS) . ' grams.',
            ]);
        }

        // Location hierarchy: the zone must belong to the city, the area to the zone.
        $zones = collect($this->carrybeeZones($cityId));

        if (! $zones->contains(fn ($z) => (int) $z['id'] === $zoneId)) {
            throw ValidationException::withMessages([
                'zone_id' => 'The selected zone does not belong to the selected city.',
            ]);
        }

        if ($areaId !== null) {
            $areas = collect($this->carrybeeAreas($cityId, $zoneId));

            if (! $areas->contains(fn ($a) => (int) $a['id'] === $areaId)) {
                throw ValidationException::withMessages([
                    'area_id' => 'The selected area does not belong to the selected zone.',
                ]);
            }
        }

        return [[
            'city_id'       => $cityId,
            'zone_id'       => $zoneId,
            'area_id'       => $areaId,
            'delivery_type' => (int) ($input['delivery_type'] ?? 1),
            'store_id'      => $store['store_id'],
            'weight_grams'  => $weight,
        ], $store['name']];
    }

    // ---------------------------------------------------------------
    // Status sync
    // ---------------------------------------------------------------

    /**
     * @return array{order: Order, courier_status: string, order_status_changed_to: ?string}
     *
     * @throws CourierBookingException
     */
    public function sync(Order $order): array
    {
        if (! $order->courier) {
            throw new CourierBookingException('This order has not been booked with a courier yet.', 422);
        }

        $before = $order->status;

        try {
            $status = app(CourierService::class)->syncStatus($order);
        } catch (\Throwable $e) {
            Log::warning('Courier status sync failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
            $status = null;
        }

        if (! $status) {
            throw new CourierBookingException('Could not fetch courier status.', 502);
        }

        $order->update(['courier_status' => $status]);

        // A finished parcel now awaits a payout from the courier (never downgrade a paid one).
        if (
            in_array(Order::resolveCourierStatusFor($order->courier, $status), ['delivered', 'returned', 'cancelled'], true)
            && $order->courier_payout_status !== 'paid'
        ) {
            $order->update(['courier_payout_status' => 'unpaid']);
        }

        // Guarded: booked only, never overrides a manual cancel/hold, forward-only.
        // Also writes the history line and the customer email (none for Steadfast "shipped").
        $changedTo = $order->applyCourierTransition(
            Order::resolveCourierStatusFor($order->courier, $status),
            'Auto-updated from courier sync (' . $status . ')'
        );

        $fresh = $order->fresh();

        return [
            'order'                   => $fresh,
            'courier_status'          => $status,
            // Pathao moves the order inside syncStatus(), so compare with the earlier status too.
            'order_status_changed_to' => $changedTo ?? ($fresh->status !== $before ? $fresh->status : null),
        ];
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function alreadyBooked(Order $order): CourierBookingException
    {
        return new CourierBookingException(
            'This order is already booked with ' . ucfirst((string) $order->courier) . '.',
            409
        );
    }

    private function sendStatusNotification(Order $order, string $status): void
    {
        if (! $order->customer_email) {
            return;
        }

        $notificationClass = match ($status) {
            'shipped'   => OrderShippedNotification::class,
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if (! $notificationClass) {
            return;
        }

        try {
            Notification::route('mail', $order->customer_email)->notify(new $notificationClass($order));
        } catch (\Throwable $e) {
            Log::warning('Status notification failed (courier sync API): ' . $e->getMessage());
        }
    }
}
