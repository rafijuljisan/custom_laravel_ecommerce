<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class CarrybeeWebhookController extends Controller
{
    /**
     * Events that should flip the merchant-facing order status.
     * Anything not listed here only updates `courier_status`.
     */
    private const STATUS_MAP = [
        'order.assigned-for-delivery' => 'shipped',
        'order.delivered'             => 'delivered',
        'order.partial-delivery'      => 'delivered',
        'order.returned'              => 'cancelled',
        'order.returned-to-merchant'  => 'cancelled',
    ];

    /**
     * Events that carry data but are not delivery states. They must not be written
     * to courier_status, or "paid" would hide "delivered".
     */
    private const NON_STATUS_EVENTS = ['order.created', 'order.updated', 'order.paid'];

    public function handle(Request $request)
    {
        // Carrybee's requirement is simply: echo back WHATEVER value arrived
        // in this header, with a 202. This applies both to their one-time
        // "Try Sandbox" verification handshake (event: webhook.integration,
        // header value: a token they generate on the fly) and to every real
        // event afterwards (header value: your configured webhook secret).
        // We must never withhold this echo based on our own validation —
        // doing so is what causes the "Actual: N/A / 401" failure.
        $receivedSecret = trim((string) $request->header('X-CB-Webhook-Integration-Header', ''));

        Log::info('Carrybee webhook received', [
            'header_present' => $request->hasHeader('X-CB-Webhook-Integration-Header'),
            'header_value'   => $receivedSecret,
            'event'          => $request->input('event'),
        ]);

        $payload       = $request->all();
        $event         = $payload['event'] ?? null;
        $consignmentId = $payload['consignment_id'] ?? null;

        // Verification handshake — nothing to process, just prove we're alive.
        if ($event === 'webhook.integration' || ! $consignmentId) {
            return response('', 202)->header('X-CB-Webhook-Integration-Header', $receivedSecret);
        }

        // For real order events, only *act* on the payload if the secret
        // matches what's configured in Settings. We still return 202 with
        // the header echoed either way (per Carrybee's contract) — we just
        // silently skip applying the update if it doesn't match, so a
        // spoofed request can't forge order status changes.
        $expectedSecret = Setting::get('carrybee_webhook_secret');

        if (! $expectedSecret || $receivedSecret !== $expectedSecret) {
            Log::warning('Carrybee webhook: secret mismatch — event ignored but acknowledged.', [
                'event' => $event,
            ]);
            return response('', 202)->header('X-CB-Webhook-Integration-Header', $receivedSecret);
        }

        $order = Order::where('consignment_id', $consignmentId)
            ->where('courier', 'carrybee')
            ->first();

        if ($order) {
            $this->applyEvent($order, $event, $payload);
        } else {
            Log::info('Carrybee webhook: no matching order for consignment ' . $consignmentId);
        }

        return response('', 202)->header('X-CB-Webhook-Integration-Header', $receivedSecret);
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

        if (in_array($event, ['order.delivered', 'order.partial-delivery', 'order.returned', 'order.paid-return'], true)
            && $order->courier_payout_status !== 'paid') {
            $fields['courier_payout_status'] = 'unpaid';
        }

        if ($event === 'order.paid') {
            $fields['courier_payout_status'] = 'paid';

            if (! empty($payload['invoice_id'])) {
                $fields['courier_invoice_id'] = substr((string) $payload['invoice_id'], 0, 100);
            }

            try {
                $fields['courier_paid_at'] = ! empty($payload['timestamptz'])
                    ? \Illuminate\Support\Carbon::parse($payload['timestamptz'])
                    : now();
            } catch (\Throwable) {
                $fields['courier_paid_at'] = now();
            }
        }

        return $fields;
    }

    private function applyEvent(Order $order, string $event, array $payload): void
    {
        $courierStatus = str_replace('order.', '', $event);
        $isStatusEvent = ! in_array($event, self::NON_STATUS_EVENTS, true);

        $updates = $isStatusEvent ? ['courier_status' => $courierStatus] : [];

        // Collected by the courier != paid to us. payment_status changes only on the
        // courier's payout event (order.paid below), a posted settlement, or manually.
        $updates += $this->courierFinanceFields($order, $event, $payload);

        $newStatus = self::STATUS_MAP[$event] ?? null;
        if ($newStatus && $order->status !== $newStatus) {
            $updates['status'] = $newStatus;
        }

        $order->update($updates);

        if ($event === 'order.paid') {
            $order->markPaidByCourierPayout(
                'Carrybee payout' . (! empty($payload['invoice_id']) ? ' ' . $payload['invoice_id'] : '')
            );
        }

        if ($isStatusEvent || $event === 'order.paid') {
            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $newStatus ?? $order->status,
                'note'       => 'Carrybee webhook: ' . $courierStatus . (! empty($payload['reason']) ? ' — ' . $payload['reason'] : ''),
                'created_at' => now(),
            ]);
        }

        if ($newStatus && $order->customer_email) {
            $notificationClass = match ($newStatus) {
                'shipped'   => OrderShippedNotification::class,
                'delivered' => OrderDeliveredNotification::class,
                default     => null,
            };

            if ($notificationClass) {
                Notification::route('mail', $order->customer_email)
                    ->notify(new $notificationClass($order));
            }
        }
    }
}
