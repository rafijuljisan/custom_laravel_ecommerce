<?php

namespace App\Services;

use App\Jobs\BookPathaoShipment;
use App\Models\CourierBookingItem;
use App\Models\Order;
use Illuminate\Support\Str;

class PathaoBulkBooking
{
    public const MAX_ORDERS = 200;

    /** Queues one job per order and returns the batch ID. */
    public function queue(array $orderIds, array $options, int $userId): string
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

        if ($ids === []) {
            throw new \DomainException('Select at least one order.');
        }

        if (count($ids) > self::MAX_ORDERS) {
            throw new \DomainException('Book at most ' . self::MAX_ORDERS . ' orders at a time.');
        }

        if (! app(PathaoService::class)->isConfigured()) {
            throw new \DomainException('Pathao is not configured. Check Settings → Courier.');
        }

        // Orders already waiting in another recent batch are not queued again.
        $busy = CourierBookingItem::whereIn('order_id', $ids)
            ->whereIn('status', CourierBookingItem::ACTIVE)
            ->where('updated_at', '>', now()->subHour())
            ->pluck('order_id')
            ->all();

        $orders = Order::whereIn('id', array_diff($ids, $busy))->get(['id', 'order_number']);

        if ($orders->isEmpty()) {
            throw new \DomainException('These orders are already being booked.');
        }

        $batchId = (string) Str::uuid();

        foreach ($orders as $order) {
            $item = CourierBookingItem::create([
                'batch_id'     => $batchId,
                'order_id'     => $order->id,
                'order_number' => $order->order_number ?? (string) $order->id,
                'user_id'      => $userId,
                'status'       => CourierBookingItem::QUEUED,
                'options'      => $options,
            ]);

            BookPathaoShipment::dispatch($item->id);
        }

        return $batchId;
    }
}
