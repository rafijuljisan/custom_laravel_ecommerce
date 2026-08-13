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

    private function applyEvent(Order $order, string $event, array $payload): void
    {
        $courierStatus = str_replace('order.', '', $event);

        $updates = ['courier_status' => $courierStatus];

        if (! empty($payload['collected_amount']) && $order->payment_method === 'cod') {
            $updates['payment_status'] = 'paid';
        }

        $newStatus = self::STATUS_MAP[$event] ?? null;
        if ($newStatus && $order->status !== $newStatus) {
            $updates['status'] = $newStatus;
        }

        $order->update($updates);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $newStatus ?? $order->status,
            'note'       => 'Carrybee webhook: ' . $courierStatus . (! empty($payload['reason']) ? ' — ' . $payload['reason'] : ''),
            'created_at' => now(),
        ]);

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
