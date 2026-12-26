<?php

namespace App\Services;

use App\Models\CourierTrackingEvent;
use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Applies a Pathao status to an order. Shared by the webhook and the status sync,
 * so both behave the same way. Safe to run twice with the same data.
 */
class PathaoStatusService
{
    /** Pathao event or status slug => internal status. Null = record it, but don't move the order. */
    private const STATUS_MAP = [
        'pickup-requested'            => null,
        'assigned-for-pickup'         => null,
        'pickup-failed'               => null,
        'pickup-cancelled'            => null,
        'pickup'                      => 'shipped',
        'picked'                      => 'shipped',
        'at-the-sorting-hub'          => 'shipped',
        'in-transit'                  => 'shipped',
        'received-at-last-mile-hub'   => 'shipped',
        'assigned-for-delivery'       => 'assigned_for_delivery',
        'delivery-failed'             => null,
        'on-hold'                     => null,
        'delivered'                   => 'delivered',
        'partial-delivery'            => 'delivered',
        'return'                      => 'returning',
        'returned'                    => 'returning',
        'returned-to-merchant'        => 'returned',
        'paid-return'                 => 'returned',
        'return-in-transit'           => 'returning',
        'return-id-created'           => null,
        'exchange'                    => null,
        'exchanged'                   => null,
    ];

    /** A late in-progress event must not replace these. */
    private const FINAL_STATUSES = ['delivered', 'partial-delivery', 'returned-to-merchant', 'paid-return'];

    /** Finished parcels that now await a payout from Pathao. */
    private const PAYOUT_STATUSES = ['delivered', 'partial-delivery', 'returned', 'returned-to-merchant', 'paid-return'];

    public function normalize(?string $status): string
    {
        $key = strtolower(trim((string) $status));
        $key = (string) preg_replace('/^order\./', '', $key);

        return trim((string) preg_replace('/[\s_]+/', '-', $key), '-');
    }

    /** Internal order status for a Pathao status, or null when it must not move the order. */
    public function internalStatus(?string $status): ?string
    {
        return self::STATUS_MAP[$this->normalize($status)] ?? null;
    }

    /**
     * @param array $data Optional: collected_amount, delivery_fee, reason, updated_at
     * @return string|null The new internal status, or null when the order was not moved.
     */
    public function apply(Order $order, string $status, array $data, string $source): ?string
    {
        $key = $this->normalize($status);

        // Saved first: order.created and order.updated carry the fee but are not parcel states.
        if (is_numeric($data['delivery_fee'] ?? null)) {
            $order->update(['courier_delivery_fee' => round((float) $data['delivery_fee'], 2)]);
        }

        // Events such as order.created, order.updated or order.paid are not parcel states.
        if (! array_key_exists($key, self::STATUS_MAP)) {
            Log::info('Pathao status not mapped.', [
                'order_id' => $order->id,
                'status'   => $status,
                'source'   => $source,
            ]);

            return null;
        }

        $label   = Str::headline($key);
        $updates = [];

        $isLateEvent = in_array($this->normalize($order->courier_status), self::FINAL_STATUSES, true)
            && ! in_array($key, self::FINAL_STATUSES, true);

        if (! $isLateEvent) {
            $updates['courier_status'] = $label;

            if (in_array($key, self::PAYOUT_STATUSES, true) && $order->courier_payout_status !== 'paid') {
                $updates['courier_payout_status'] = 'unpaid';
            }

            if (in_array($key, self::PAYOUT_STATUSES, true) && is_numeric($data['collected_amount'] ?? null)) {
                $updates['courier_collected_amount'] = round((float) $data['collected_amount'], 2);
            }
        }

        // Courier amounts are saved before the status moves, so observers see them.
        if ($updates !== []) {
            $order->update($updates);
        }

        $reason  = is_scalar($data['reason'] ?? null) ? trim((string) $data['reason']) : '';
        $message = $label . ($reason !== '' ? ' — ' . Str::limit($reason, 200) : '');

        $this->recordTracking($order, $message, self::STATUS_MAP[$key], $data['updated_at'] ?? null);

        return $order->applyCourierTransition(self::STATUS_MAP[$key], "Pathao {$source}: {$message}");
    }

    private function recordTracking(Order $order, string $message, ?string $derived, mixed $time): void
    {
        $eventAt = null;

        if (is_string($time) && $time !== '') {
            try {
                $eventAt = Carbon::parse($time, 'Asia/Dhaka')->setTimezone(config('app.timezone'));
            } catch (\Throwable $e) {
                $eventAt = null;
            }
        }

        $hash = sha1(mb_strtolower($message) . '|' . ($eventAt?->toIso8601String() ?? ''));

        try {
            CourierTrackingEvent::firstOrCreate(
                ['order_id' => $order->id, 'message_hash' => $hash],
                [
                    'courier'        => 'pathao',
                    'message'        => $message,
                    'event_at'       => $eventAt ?? now(),
                    'derived_status' => $derived,
                ]
            );
        } catch (QueryException $e) {
            // A duplicate insert from a parallel request is fine. Anything else is reported.
            if (($e->errorInfo[0] ?? null) !== '23000') {
                throw $e;
            }
        }
    }
}
