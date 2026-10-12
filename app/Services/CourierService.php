<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Codeboxr\RedxCourier\Facade\RedxCourier;
use Enan\PathaoCourier\Facades\PathaoCourier;
use Illuminate\Http\Request as HttpRequest;

class CourierService
{
    public function __construct(
        protected CarrybeeService $carrybee,
        protected SteadfastService $steadfast
    ) {
    }

    // ---------------------------------------------------------------
    // Unified entry point
    //
    // $options is used by couriers that need extra runtime data not
    // stored on the Order model (e.g. Carrybee's city_id/zone_id/area_id
    // picked by the admin right before booking).
    // ---------------------------------------------------------------

    public function book(Order $order, string $courier, array $options = []): array
    {
        return match ($courier) {
            'steadfast' => $this->bookSteadfast($order, $options),
            'redx'      => $this->bookRedx($order),
            'pathao'    => $this->bookPathao($order),
            'carrybee'  => $this->bookCarrybee($order, $options),
            default     => throw new \InvalidArgumentException("Unsupported courier: {$courier}"),
        };
    }

    // ---------------------------------------------------------------
    // Steadfast
    // ---------------------------------------------------------------

    private function bookSteadfast(Order $order, array $options = []): array
    {
        // Steadfast's API has no city/zone/area hierarchy of its own — it only
        // takes one free-text `recipient_address` field. District/Upazila (when
        // supplied from the admin picker) are prepended for a more precise,
        // human-readable address; they're never sent as separate structured fields.
        $addressParts = array_filter([
            $order->shipping_address,
            $options['upazila_name']  ?? null,
            $options['district_name'] ?? null,
            $order->city,
        ]);

        $consignment = $this->steadfast->createOrder([
            'invoice'           => $order->order_number,
            'recipient_name'    => $order->customer_name,
            'recipient_phone'   => $order->customer_phone,
            'recipient_address' => implode(', ', $addressParts),
            'cod_amount'        => $order->payment_method === 'cod' ? (float) $order->total : 0,
            'note'              => $order->notes ?? '',
        ]);

        return [
            'courier'         => 'steadfast',
            'consignment_id'  => (string) $consignment['consignment_id'],
            'tracking_number' => $consignment['tracking_code'],
            'tracking_url'    => $this->steadfastTrackingUrl($consignment),
            'courier_status'  => $consignment['status'] ?? 'in_review',
        ];
    }

    // ---------------------------------------------------------------
    // RedX
    // ---------------------------------------------------------------

    /**
     * Steadfast's public tracking page uses a random token (/tl/<token>) that cannot be
     * built from the tracking code, and the old /t/<code> format is dead. Use a link only
     * if the API actually returned one; otherwise null (the admin order page has its own
     * tracking timeline).
     */
    private function steadfastTrackingUrl(array $consignment): ?string
    {
        $link = $consignment['tracking_link'] ?? null;

        if (is_string($link) && preg_match('#^https://([a-z0-9-]+\.)?steadfast\.com\.bd/#i', $link) === 1) {
            return mb_substr($link, 0, 500);
        }

        return null;
    }

    private function bookRedx(Order $order): array
    {
        $response = RedxCourier::order()->create([
            'customer_name'          => $order->customer_name,
            'customer_phone'         => $order->customer_phone,
            'delivery_area'          => $order->city,
            'delivery_area_id'       => config('services.redx.default_area_id'),
            'customer_address'       => $order->shipping_address . ', ' . $order->city,
            'merchant_invoice_id'    => $order->order_number,
            'cash_collection_amount' => $order->payment_method === 'cod' ? (float) $order->total : 0,
            'parcel_weight'          => (int) (($order->weight_kg ?? 0.5) * 1000), // kg → grams
            'instruction'            => $order->notes ?? '',
            'value'                  => (float) $order->total,
            'pickup_store_id'        => config('services.redx.store_id'),
        ]);

        $trackingId = $response['tracking_id'] ?? null;

        if (! $trackingId) {
            throw new \RuntimeException('RedX: Booking failed — no tracking ID returned.');
        }

        return [
            'courier'         => 'redx',
            'consignment_id'  => (string) $trackingId,
            'tracking_number' => (string) $trackingId,
            'tracking_url'    => 'https://redx.com.bd/track-parcel/?trackingId=' . $trackingId,
            'courier_status'  => 'pending',
        ];
    }

    // ---------------------------------------------------------------
    // Pathao
    // ---------------------------------------------------------------

    private function bookPathao(Order $order): array
    {
        // Pathao requires pre-configured store + city/zone/area IDs.
        // Run: php artisan set:pathao-courier  (one-time setup)
        $fakeRequest = new HttpRequest([
            'store_id'           => config('services.pathao.store_id'),
            'merchant_order_id'  => $order->order_number,
            'sender_name'        => config('app.name'),
            'sender_phone'       => config('services.pathao.sender_phone'),
            'recipient_name'     => $order->customer_name,
            'recipient_phone'    => $order->customer_phone,
            'recipient_address'  => $order->shipping_address,
            'recipient_city'     => config('services.pathao.default_city_id'),
            'recipient_zone'     => config('services.pathao.default_zone_id'),
            'recipient_area'     => config('services.pathao.default_area_id'),
            'delivery_type'      => 48,  // Normal delivery
            'item_type'          => 2,   // Parcel
            'item_quantity'      => $order->items->count(),
            'item_weight'        => $order->weight_kg ?? 0.5,
            'amount_to_collect'  => $order->payment_method === 'cod' ? (float) $order->total : 0,
            'item_description'   => 'Order #' . $order->order_number,
        ]);

        $response = PathaoCourier::CREATE_ORDER($fakeRequest);

        $consignmentId = $response['consignment_id'] ?? null;

        if (! $consignmentId) {
            throw new \RuntimeException('Pathao: Booking failed — ' . json_encode($response));
        }

        return [
            'courier'         => 'pathao',
            'consignment_id'  => (string) $consignmentId,
            'tracking_number' => (string) $consignmentId,
            'tracking_url'    => null,
            'courier_status'  => 'in_review',
        ];
    }

    // ---------------------------------------------------------------
    // Carrybee
    // ---------------------------------------------------------------

    private function bookCarrybee(Order $order, array $options): array
    {
        foreach (['city_id', 'zone_id'] as $required) {
            if (empty($options[$required])) {
                throw new \InvalidArgumentException("Carrybee: '{$required}' is required — please select it before booking.");
            }
        }

        if (! $this->carrybee->isConfigured()) {
            throw new \RuntimeException('Carrybee is not configured yet. Add your API credentials and store ID in Settings.');
        }

        $payload = array_filter([
            'store_id'              => $this->carrybee->storeId($options['store_id'] ?? null),
            'merchant_order_id'     => $order->order_number,
            'delivery_type'         => $options['delivery_type'] ?? 1, // 1=Normal, 2=Express
            'product_type'          => $options['product_type'] ?? 1,  // 1=Parcel
            'recipient_phone'       => $order->customer_phone,
            'recipient_name'        => $order->customer_name,
            'recipient_address'     => trim($order->shipping_address . ', ' . $order->city),
            'city_id'                => $options['city_id'],
            'zone_id'                => $options['zone_id'],
            'area_id'                => $options['area_id'] ?? null,
            'special_instruction'   => $order->notes ?? null,
            'product_description'   => 'Order #' . $order->order_number,
            // Grams. The admin-confirmed weight from the booking modal wins; otherwise fall back
            // to the order's stored kg. Carrybee accepts 1–25,000 g.
            'item_weight'           => max(1, min(25000, (int) ($options['weight_grams'] ?? round(($order->weight_kg ?? 0.5) * 1000)))),
            'item_quantity'         => max(1, (int) $order->items->sum('quantity')),
            'collectable_amount'    => $order->payment_method === 'cod' ? (int) round($order->total) : 0,
        ], fn ($v) => $v !== null);

        $result = $this->carrybee->createOrder($payload);

        if (empty($result['consignment_id'])) {
            throw new \RuntimeException('Carrybee: booking failed — no consignment ID returned.');
        }

        return [
            'courier'         => 'carrybee',
            'consignment_id'  => (string) $result['consignment_id'],
            'tracking_number' => (string) $result['consignment_id'],
            'tracking_url'    => $this->carrybee->trackingUrl((string) $result['consignment_id']),
            'courier_status'  => 'pending',
            'delivery_fee'    => is_numeric($result['delivery_fee'] ?? null) ? round((float) $result['delivery_fee'], 2) : null,
            'cod_fee'         => is_numeric($result['cod_fee'] ?? null) ? round((float) $result['cod_fee'], 2) : null,
        ];
    }

    // ---------------------------------------------------------------
    // Status sync
    // ---------------------------------------------------------------

    public function syncStatus(Order $order): ?string
    {
        if (! $order->courier || ! $order->consignment_id) return null;

        try {
            if ($order->courier === 'steadfast') {
                return $this->steadfast->statusByConsignmentId($order->consignment_id);
            }
            if ($order->courier === 'redx') {
                $res = RedxCourier::order()->orderDetails($order->consignment_id);
                return $res['parcel']['status'] ?? null;
            }
            if ($order->courier === 'carrybee') {
                $res = $this->carrybee->orderDetails($order->consignment_id);
                $this->storeCarrybeeFinance($order, $res);
                return $res['transfer_status'] ?? null;
            }
        } catch (\Throwable $e) {
            Log::warning('CourierService::syncStatus failed — ' . $e->getMessage());
        }

        return null;
    }

    // ---------------------------------------------------------------
    // Exposes the CarrybeeService for callers that need location
    // lookups (city/zone/area dropdowns) without a separate binding.
    // ---------------------------------------------------------------

    public function carrybee(): CarrybeeService
    {
        return $this->carrybee;
    }

    /**
     * Save the charges, collected cash and payout reference Carrybee reports for a parcel.
     * Payout state is only set to "paid" when Carrybee's payment_status says exactly that;
     * the order.paid webhook is the primary source.
     */
    private function storeCarrybeeFinance(Order $order, array $details): void
    {
        $fields = [];

        foreach ([
            'delivery_fee'     => 'courier_delivery_fee',
            'cod_fee'          => 'courier_cod_fee',
            'collected_amount' => 'courier_collected_amount',
        ] as $key => $column) {
            if (isset($details[$key]) && is_numeric($details[$key])) {
                $fields[$column] = round((float) $details[$key], 2);
            }
        }

        if (! empty($details['invoice_id'])) {
            $fields['courier_invoice_id'] = substr((string) $details['invoice_id'], 0, 100);
        }

        if (strtolower((string) ($details['payment_status'] ?? '')) === 'paid') {
            $fields['courier_payout_status'] = 'paid';
        }

        if (! empty($fields)) {
            $order->update($fields);
        }
    }

    public function steadfast(): SteadfastService
    {
        return $this->steadfast;
    }

    /**
     * Current Steadfast wallet balance in BDT. Throws if not configured
     * or the API call fails — callers should catch and flash an error.
     */
    public function steadfastBalance(): int
    {
        return $this->steadfast->getBalance();
    }
}
