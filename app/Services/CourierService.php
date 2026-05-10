<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use SteadFast\SteadFastCourierLaravelPackage\Facades\SteadfastCourier;
use Codeboxr\RedxCourier\Facade\RedxCourier;
use Enan\PathaoCourier\Facades\PathaoCourier;
use Illuminate\Http\Request as HttpRequest;

class CourierService
{
    // ---------------------------------------------------------------
    // Unified entry point
    // ---------------------------------------------------------------

    public function book(Order $order, string $courier): array
    {
        return match ($courier) {
            'steadfast' => $this->bookSteadfast($order),
            'redx'      => $this->bookRedx($order),
            'pathao'    => $this->bookPathao($order),
            default     => throw new \InvalidArgumentException("Unsupported courier: {$courier}"),
        };
    }

    // ---------------------------------------------------------------
    // Steadfast
    // ---------------------------------------------------------------

    private function bookSteadfast(Order $order): array
    {
        $response = SteadfastCourier::placeOrder([
            'invoice'           => $order->order_number,
            'recipient_name'    => $order->customer_name,
            'recipient_phone'   => $order->customer_phone,
            'recipient_address' => $order->shipping_address . ', ' . $order->city,
            'cod_amount'        => $order->payment_method === 'cod' ? (float) $order->total : 0,
            'note'              => $order->notes ?? '',
        ]);

        if (($response['status'] ?? null) !== 200) {
            throw new \RuntimeException('Steadfast: ' . ($response['message'] ?? 'Booking failed'));
        }

        $consignment = $response['consignment'];

        return [
            'courier'         => 'steadfast',
            'consignment_id'  => (string) $consignment['consignment_id'],
            'tracking_number' => $consignment['tracking_code'],
            'tracking_url'    => 'https://steadfast.com.bd/t/' . $consignment['tracking_code'],
            'courier_status'  => $consignment['status'] ?? 'in_review',
        ];
    }

    // ---------------------------------------------------------------
    // RedX
    // ---------------------------------------------------------------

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
    // Status sync (Steadfast only for now)
    // ---------------------------------------------------------------

    public function syncStatus(Order $order): ?string
    {
        if (! $order->courier || ! $order->consignment_id) return null;

        try {
            if ($order->courier === 'steadfast') {
                $res = SteadfastCourier::checkDeliveryStatusByConsignmentId($order->consignment_id);
                return $res['delivery_status'] ?? null;
            }
            if ($order->courier === 'redx') {
                $res = RedxCourier::order()->orderDetails($order->consignment_id);
                return $res['parcel']['status'] ?? null;
            }
        } catch (\Throwable $e) {
            Log::warning('CourierService::syncStatus failed — ' . $e->getMessage());
        }

        return null;
    }
}
