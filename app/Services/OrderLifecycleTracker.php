<?php

namespace App\Services;

use App\Models\FbCapiEvent;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;

/**
 * Server-side-only custom order events, sent to Facebook and TikTok through
 * FacebookConversionService::send() (which mirrors to TikTok).
 *
 * Each event is sent once per order (deterministic event id).
 */
class OrderLifecycleTracker
{
    public const CONFIRMED = 'OrderConfirmed';

    /** Order status => custom event name. */
    public const STATUS_EVENTS = [
        'shipped'   => 'OrderShipped',
        'delivered' => 'OrderDelivered',
        'returning' => 'OrderReturning',
        'returned'  => 'OrderReturned',
    ];

    /** @return array<int, string> */
    public static function eventNames(): array
    {
        return array_merge([self::CONFIRMED], array_values(self::STATUS_EVENTS));
    }

    /** OrderShipped => order-123-shipped */
    public static function eventId(Order $order, string $eventName): string
    {
        return 'order-' . $order->id . '-' . strtolower(substr($eventName, strlen('Order')));
    }

    public static function track(Order $order, string $eventName): bool
    {
        if (! in_array($eventName, self::eventNames(), true)) {
            return false;
        }

        $eventId = self::eventId($order, $eventName);

        // Atomic guard against two simultaneous webhook retries, then the durable check.
        if (! Cache::add('lifecycle_event:' . $eventId, true, now()->addMinutes(5))) {
            return false;
        }

        if (FbCapiEvent::where('event_id', $eventId)->exists()) {
            return false;
        }

        $order->loadMissing('items');

        return FacebookConversionService::send(
            eventName: $eventName,
            eventId: $eventId,
            customData: [
                'value'        => (float) $order->total,
                'currency'     => 'BDT',
                'content_ids'  => $order->items->pluck('product_id')->filter()->values()->all(),
                'content_type' => 'product',
                'num_items'    => (int) $order->items->sum('quantity'),
                'order_id'     => $order->order_number ?? (string) $order->id,
                'order_status' => $order->status,
            ],
            email: $order->customer_email,
            phone: $order->customer_phone,
            orderId: $order->id,
            extraUserData: AnalyticsService::orderExtraUserData($order),
            context: [
                // The current request is an admin or a courier webhook, so always
                // use what was captured from the customer at order time.
                'ip'               => $order->ip_address,
                'user_agent'       => $order->user_agent,
                'fbc'              => $order->fbc,
                'fbp'              => $order->fbp,
                'ttclid'           => $order->ttclid,
                'ttp'              => $order->ttp,
                'event_source_url' => $order->landing_url ?: route('home'),
            ]
        );
    }
}
