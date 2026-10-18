<?php

namespace App\Http\Controllers;

use App\Models\CourierTrackingEvent;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CarrybeeWebhookController extends Controller
{
    /**
     * Events that carry data but are not delivery states. They must not be written
     * to courier_status, or "paid" would hide "delivered".
     */
    private const NON_STATUS_EVENTS = ['order.created', 'order.updated', 'order.paid'];

    /** Events that only carry fees; too noisy for the tracking timeline. */
    private const NO_TIMELINE_EVENTS = ['order.created', 'order.updated'];

    /** Timeline wording per event. Unknown events fall back to a prettified name. */
    private const EVENT_LABELS = [
        'order.pickup-requested'                => 'Pickup requested',
        'order.assigned-for-pickup'             => 'Assigned for pickup',
        'order.picked'                          => 'Picked up from store',
        'order.pickup-failed'                   => 'Pickup failed',
        'order.pickup-cancelled'                => 'Pickup cancelled',
        'order.at-the-sorting-hub'              => 'At the sorting hub',
        'order.on-the-way-to-central-warehouse' => 'On the way to central warehouse',
        'order.at-central-warehouse'            => 'At central warehouse',
        'order.in-transit'                      => 'In transit',
        'order.received-at-last-mile-hub'       => 'Received at last-mile hub',
        'order.assigned-for-delivery'           => 'Assigned for delivery',
        'order.delivery-on-hold'                => 'Delivery on hold',
        'order.delivered'                       => 'Delivered',
        'order.partial-delivery'                => 'Partially delivered',
        'order.delivery-failed'                 => 'Delivery failed',
        'order.returned'                        => 'Return started',
        'order.paid-return'                     => 'Paid return',
        'order.exchange'                        => 'Exchange',
        'order.paid'                            => 'Payout paid',
        'order.returned-at-sorting'             => 'Returned parcel at sorting hub',
        'order.returned-in-transit'             => 'Returned parcel in transit',
        'order.returned-to-merchant'            => 'Returned to merchant',
    ];

    public function handle(Request $request)
    {
        // Carrybee's requirement is simply: echo back WHATEVER value arrived
        // in this header, with a 202. This applies both to their one-time
        // "Try Sandbox" verification handshake (event: webhook.integration,
        // header value: a token they generate on the fly) and to every real
        // event afterwards (header value: your configured webhook secret).
        // We must never withhold this echo based on our own validation.
        $receivedSecret = trim((string) $request->header('X-CB-Webhook-Integration-Header', ''));

        // Carrybee's webhook-events page documents X-Carrybee-Webhook-Signature instead.
        // Accept it as a fallback for verification only (the echo below stays as-is).
        $verifySecret = $receivedSecret !== ''
            ? $receivedSecret
            : trim(trim((string) $request->header('X-Carrybee-Webhook-Signature', '')), '"');

        Log::info('Carrybee webhook received', [
            'header_present' => $request->hasHeader('X-CB-Webhook-Integration-Header'),
            'signature_present' => $request->hasHeader('X-Carrybee-Webhook-Signature'),
            'event'          => $request->input('event'),
        ]);

        $payload       = $request->all();
        $event         = $payload['event'] ?? null;
        $consignmentId = $payload['consignment_id'] ?? null;

        if ($event === 'order.create-failed') {
            Log::warning('Carrybee order.create-failed', [
                'merchant_order_id' => $payload['merchant_order_id'] ?? null,
                'reason'            => $payload['reason'] ?? null,
                'causes'            => $payload['causes'] ?? null,
            ]);
        }

        // Verification handshake / events without a consignment — nothing to process.
        if ($event === 'webhook.integration' || ! $consignmentId || ! is_string($event)) {
            return $this->acknowledge($receivedSecret);
        }

        // Only *act* on the payload if the secret matches Settings. We still
        // return 202 either way (per Carrybee's contract), so a spoofed request
        // can't forge order changes.
        $expectedSecret = (string) Setting::get('carrybee_webhook_secret');

        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $verifySecret)) {
            Log::warning('Carrybee webhook: secret mismatch — event ignored but acknowledged.', [
                'event' => $event,
            ]);

            return $this->acknowledge($receivedSecret);
        }

        try {
            $notify = DB::transaction(fn () => $this->applyEvent((string) $consignmentId, $event, $payload));

            $this->sendCustomerNotification($notify);
        } catch (\Throwable $e) {
            Log::error('Carrybee webhook processing failed', [
                'event'          => $event,
                'consignment_id' => $consignmentId,
                'error'          => $e->getMessage(),
            ]);
        }

        return $this->acknowledge($receivedSecret);
    }

    private function acknowledge(string $receivedSecret)
    {
        return response('', 202)->header('X-CB-Webhook-Integration-Header', $receivedSecret);
    }

    /**
     * Applies one event to its order inside a transaction (row-locked, so a retried
     * or concurrent delivery of the same event can't double-apply).
     *
     * @return array{order: Order, class: class-string}|null Customer email to send after commit.
     */
    private function applyEvent(string $consignmentId, string $event, array $payload): ?array
    {
        $order = Order::where('consignment_id', $consignmentId)
            ->where('courier', 'carrybee')
            ->lockForUpdate()
            ->first();

        if (! $order) {
            Log::info('Carrybee webhook: no matching order for consignment ' . $consignmentId);

            return null;
        }

        $courierStatus = str_replace('order.', '', $event);
        $isStatusEvent = ! in_array($event, self::NON_STATUS_EVENTS, true);
        $resolved      = Order::resolveCarrybeeStatus($event);

        // Tracking timeline row. A repeat of the same event (Carrybee retry) is skipped entirely.
        if (! in_array($event, self::NO_TIMELINE_EVENTS, true)) {
            $tracking = CourierTrackingEvent::firstOrCreate(
                [
                    'order_id'     => $order->id,
                    'message_hash' => sha1($order->id . '|' . $event . '|' . ($payload['timestamptz'] ?? '') . '|' . $order->consignment_id),
                ],
                [
                    'courier'        => 'carrybee',
                    'message'        => $this->timelineMessage($event, $payload),
                    'event_at'       => $this->eventTime($payload),
                    'derived_status' => $resolved,
                ]
            );

            if (! $tracking->wasRecentlyCreated) {
                return null;
            }
        }

        $previousStatus = $order->status;

        $updates = $isStatusEvent ? ['courier_status' => $courierStatus] : [];

        // Collected by the courier != paid to us. payment_status changes only on the
        // courier's payout event (order.paid below), a posted settlement, or manually.
        $updates += $this->courierFinanceFields($order, $event, $payload);

        // Forward-only, booked parcels only, never overrides manual cancel/hold.
        $newStatus = $order->courierTransitionTo($resolved);

        if ($newStatus) {
            $updates['status'] = $newStatus;
        }

        if (! empty($updates)) {
            $order->update($updates);
        }

        if ($event === 'order.paid') {
            $order->markPaidByCourierPayout(
                'Carrybee payout' . (! empty($payload['invoice_id']) ? ' ' . $payload['invoice_id'] : '')
            );
        }

        if ($newStatus) {
            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $newStatus,
                'note'       => 'Carrybee webhook: ' . $courierStatus . (! empty($payload['reason']) ? ' — ' . Str::limit((string) $payload['reason'], 150) : ''),
                'created_at' => now(),
            ]);
        }

        if (! $newStatus || ! $order->customer_email) {
            return null;
        }

        $class = match (true) {
            $newStatus === 'delivered' => OrderDeliveredNotification::class,
            in_array($newStatus, ['shipped', 'assigned_for_delivery'], true)
                && in_array($previousStatus, ['pending', 'processing'], true) => OrderShippedNotification::class,
            default => null,
        };

        return $class ? ['order' => $order->fresh(), 'class' => $class] : null;
    }

    /**
     * Courier charges, cash collected and payout state carried by an event.
     * These prefill Finance → Settlements; they never touch the customer-facing
     * payment_status.
     */
    private function courierFinanceFields(Order $order, string $event, array $payload): array
    {
        $fields = [];

        foreach ([
            'delivery_fee'     => 'courier_delivery_fee',
            'cod_fee'          => 'courier_cod_fee',
            'collected_amount' => 'courier_collected_amount',
        ] as $key => $column) {
            if (isset($payload[$key]) && is_numeric($payload[$key])) {
                $fields[$column] = round((float) $payload[$key], 2);
            }
        }

        if (in_array($event, [
                'order.delivered', 'order.partial-delivery', 'order.returned',
                'order.returned-to-merchant', 'order.paid-return',
            ], true)
            && $order->courier_payout_status !== 'paid') {
            $fields['courier_payout_status'] = 'unpaid';
        }

        if ($event === 'order.paid') {
            $fields['courier_payout_status'] = 'paid';

            if (! empty($payload['invoice_id'])) {
                $fields['courier_invoice_id'] = substr((string) $payload['invoice_id'], 0, 100);
            }

            $fields['courier_paid_at'] = $this->eventTime($payload);
        }

        return $fields;
    }

    /** One readable timeline line: label plus any rider / attempt / reason / money details. */
    private function timelineMessage(string $event, array $payload): string
    {
        $message = self::EVENT_LABELS[$event]
            ?? ucfirst(str_replace('-', ' ', str_replace('order.', '', $event)));

        $details = [];

        if (! empty($payload['agent_name'])) {
            $details[] = 'Rider: ' . $payload['agent_name']
                . (! empty($payload['agent_phone']) ? ' (' . $payload['agent_phone'] . ')' : '');
        }

        if (isset($payload['attempt']) && is_numeric($payload['attempt'])) {
            $details[] = 'Attempt ' . (int) $payload['attempt'];
        }

        if (! empty($payload['reason']) && is_scalar($payload['reason'])) {
            $details[] = 'Reason: ' . $payload['reason'];
        }

        if (! empty($payload['remarks']) && is_scalar($payload['remarks'])) {
            $details[] = 'Remarks: ' . $payload['remarks'];
        }

        if (isset($payload['collected_amount']) && is_numeric($payload['collected_amount'])) {
            $details[] = 'Collected ৳' . number_format((float) $payload['collected_amount'], 2);
        }

        if (! empty($payload['invoice_id']) && is_scalar($payload['invoice_id'])) {
            $details[] = 'Payout ref ' . $payload['invoice_id'];
        }

        if ($details) {
            $message .= ' — ' . implode(' · ', $details);
        }

        return Str::limit($message, 500, '…');
    }

    private function eventTime(array $payload): Carbon
    {
        try {
            return ! empty($payload['timestamptz']) ? Carbon::parse($payload['timestamptz']) : now();
        } catch (\Throwable) {
            return now();
        }
    }

    /** @param array{order: Order, class: class-string}|null $notify */
    private function sendCustomerNotification(?array $notify): void
    {
        if (! $notify || ! $notify['order']->customer_email) {
            return;
        }

        try {
            Notification::route('mail', $notify['order']->customer_email)
                ->notify(new $notify['class']($notify['order']));
        } catch (\Throwable $e) {
            Log::warning('Carrybee status notification failed: ' . $e->getMessage());
        }
    }
}
