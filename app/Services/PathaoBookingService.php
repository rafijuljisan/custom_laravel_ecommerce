<?php

namespace App\Services;

use App\Models\Order;
use App\Support\BdPhone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Turns an order into a Pathao shipment. Used by single and bulk booking.
 *
 * Options (all optional):
 *  store_id, city_id, zone_id, area_id, delivery_type, item_type,
 *  weight_grams, special_instruction
 */
class PathaoBookingService
{
    public const DELIVERY_NORMAL    = 48;
    public const DELIVERY_ON_DEMAND = 12;

    public const ITEM_DOCUMENT = 1;
    public const ITEM_PARCEL   = 2;

    public const MIN_GRAMS = 500;
    public const MAX_GRAMS = 10000;

    public function __construct(private PathaoService $pathao)
    {
    }

    /** Creates the shipment at Pathao. Saving it on the order is the caller's job. */
    public function book(Order $order, array $options = []): array
    {
        $payload = $this->payload($order, $options);
        $claim   = 'pathao_booking_order_' . $order->id;

        // Atomic: only one request or worker can hold the claim for an order.
        if (! Cache::add($claim, true, now()->addMinutes(30))) {
            throw new \DomainException('This order is being booked or was just attempted. Check the Pathao panel, then try again in 30 minutes.');
        }

        if (Order::whereKey($order->id)->value('courier')) {
            Cache::forget($claim);
            throw new \DomainException('This order is already booked.');
        }

        try {
            $data = $this->pathao->createOrder($payload);
        } catch (\RuntimeException $e) {
            // No reply means the parcel may exist, so the claim is kept in that case.
            if (! $e->getPrevious() instanceof ConnectionException) {
                Cache::forget($claim);
            }

            if ($e->getPrevious() instanceof ConnectionException) {
                throw new \RuntimeException(
                    "No reply from Pathao. The parcel may still have been created: search for {$order->order_number} in the Pathao panel before booking again.",
                    0,
                    $e
                );
            }

            throw $e;
        }

        $consignmentId = (string) $data['consignment_id'];

        return [
            'courier'         => 'pathao',
            'consignment_id'  => $consignmentId,
            'tracking_number' => $consignmentId,
            'tracking_url'    => $this->pathao->trackingUrl($consignmentId, $payload['recipient_phone']),
            'courier_status'  => (string) ($data['order_status'] ?? 'Pending'),
            'delivery_fee'    => is_numeric($data['delivery_fee'] ?? null) ? round((float) $data['delivery_fee'], 2) : null,
            'cod_fee'         => null,
        ];
    }

    /** Validated request body. In automatic mode this makes no API call. */
    public function payload(Order $order, array $options = []): array
    {
        $order->loadMissing('items');

        $phone = BdPhone::normalize($order->customer_phone);

        if ($phone === null) {
            throw new \DomainException('Invalid customer phone. Use an 11-digit mobile number like 01712345678.');
        }

        $name = trim((string) $order->customer_name);

        if (mb_strlen($name) < 3) {
            throw new \DomainException('Pathao needs a recipient name of at least 3 characters.');
        }

        $address = collect([$order->shipping_address, $order->city, $order->postal_code])
            ->map(fn ($part) => trim((string) $part))
            ->filter()
            ->implode(', ');

        if (mb_strlen($address) < 10) {
            throw new \DomainException('Pathao needs a full address of at least 10 characters.');
        }

        $payload = [
            'store_id'          => $this->resolveStoreId($options['store_id'] ?? null),
            'merchant_order_id' => (string) $order->order_number,
            'recipient_name'    => mb_substr($name, 0, 100),
            'recipient_phone'   => $phone,
            'recipient_address' => mb_substr($address, 0, 220),
            'delivery_type'     => $this->deliveryType($options),
            'item_type'         => $this->itemType($options),
            'item_quantity'     => max(1, (int) $order->items->sum('quantity')),
            'item_weight'       => $this->weightKg($order, $options['weight_grams'] ?? null),
            'item_description'  => Str::limit(
                $order->items->map(fn ($i) => $i->product_name . ' x' . $i->quantity)->implode(', '),
                200
            ),
            'amount_to_collect' => $order->payment_method === 'cod' ? (int) round((float) $order->total) : 0,
        ];

        $instruction = trim((string) ($options['special_instruction'] ?? $order->notes));

        if ($instruction !== '') {
            $payload['special_instruction'] = Str::limit($instruction, 200);
        }

        // Pathao rejects null locations, so they are added only when picked.
        return $payload + $this->location($options);
    }

    /** Delivery price quote. City and zone are required by Pathao. */
    public function price(Order $order, array $options): array
    {
        if (empty($options['city_id']) || empty($options['zone_id'])) {
            throw new \DomainException('Select a city and zone to check the price.');
        }

        $location = $this->location($options);

        return $this->pathao->pricePlan([
            'store_id'       => $this->resolveStoreId($options['store_id'] ?? null),
            'item_type'      => $this->itemType($options),
            'delivery_type'  => $this->deliveryType($options),
            'item_weight'    => $this->weightKg($order, $options['weight_grams'] ?? null),
            'recipient_city' => $location['recipient_city'],
            'recipient_zone' => $location['recipient_zone'],
        ]);
    }

    /** Weight in kg. Lighter parcels are raised to Pathao's 0.5 kg minimum. */
    public function weightKg(Order $order, mixed $grams = null): float
    {
        $grams = (int) ($grams ?: $order->calculateParcelWeightGrams());

        if ($grams > self::MAX_GRAMS) {
            throw new \DomainException('Pathao accepts up to 10 kg per parcel.');
        }

        return round(max(self::MIN_GRAMS, $grams) / 1000, 2);
    }

    private function resolveStoreId(mixed $requested): int
    {
        $stores = collect($this->pathao->stores());

        if ($stores->isEmpty()) {
            throw new \DomainException('No Pathao store loaded. Go to Settings → Courier and click Connect & Load Stores.');
        }

        $store = $requested
            ? $stores->firstWhere('store_id', (string) $requested)
            : $stores->first();

        if (! $store) {
            throw new \DomainException('Select a valid Pathao pickup store.');
        }

        return (int) $store['store_id'];
    }

    private function deliveryType(array $options): int
    {
        return (int) ($options['delivery_type'] ?? 0) === self::DELIVERY_ON_DEMAND
            ? self::DELIVERY_ON_DEMAND
            : self::DELIVERY_NORMAL;
    }

    private function itemType(array $options): int
    {
        return (int) ($options['item_type'] ?? 0) === self::ITEM_DOCUMENT
            ? self::ITEM_DOCUMENT
            : self::ITEM_PARCEL;
    }

    private function location(array $options): array
    {
        $cityId = (int) ($options['city_id'] ?? 0);
        $zoneId = (int) ($options['zone_id'] ?? 0);
        $areaId = (int) ($options['area_id'] ?? 0);

        if (! $cityId && ! $zoneId && ! $areaId) {
            return [];
        }

        if (! $cityId || ! $zoneId) {
            throw new \DomainException('Select both city and zone, or leave the location on automatic.');
        }

        if (! collect($this->pathao->zones($cityId))->contains('id', $zoneId)) {
            throw new \DomainException('The selected zone does not belong to the selected city.');
        }

        $location = ['recipient_city' => $cityId, 'recipient_zone' => $zoneId];

        if ($areaId) {
            if (! collect($this->pathao->areas($zoneId))->contains('id', $areaId)) {
                throw new \DomainException('The selected area does not belong to the selected zone.');
            }

            $location['recipient_area'] = $areaId;
        }

        return $location;
    }
}
