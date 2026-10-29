<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\OrderLifecycleTracker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Fires the Shipped / Delivered / Returning / Returned events whenever an order's
 * status changes — from the admin UI, the mobile API, or courier webhooks.
 */
class OrderTrackingObserver
{
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        $eventName = OrderLifecycleTracker::STATUS_EVENTS[$order->status] ?? null;

        if (! $eventName) {
            return;
        }

        $orderId = $order->id;

        // Webhooks change status inside DB transactions; wait for the commit.
        DB::afterCommit(function () use ($orderId, $eventName) {
            try {
                $fresh = Order::with('items')->find($orderId);

                // Only orders an admin confirmed (Confirm Purchase) are reported,
                // so fake / fraud orders never reach ad platforms.
                if (! $fresh || empty($fresh->fb_purchase_sent_at)) {
                    return;
                }

                OrderLifecycleTracker::track($fresh, $eventName);
            } catch (\Throwable $e) {
                Log::warning('Order lifecycle event skipped: ' . $e->getMessage(), [
                    'order' => $orderId,
                    'event' => $eventName,
                ]);
            }
        });
    }
}
