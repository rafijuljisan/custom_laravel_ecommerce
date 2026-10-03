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

class SteadfastWebhookController extends Controller
{
    /**
     * Steadfast delivery statuses that should flip the merchant-facing
     * order status. Anything not listed here only updates `courier_status`.
     */
    private const STATUS_MAP = [
        'delivered'         => 'delivered',
        'partial_delivered' => 'delivered',
        'cancelled'         => 'cancelled',
    ];

    public function handle(Request $request)
    {
        $expectedToken = Setting::get('steadfast_webhook_token');
        $authHeader    = (string) $request->header('Authorization', '');
        $receivedToken = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : $authHeader;

        if (! $expectedToken || $receivedToken !== $expectedToken) {
            Log::warning('Steadfast webhook: token mismatch — request rejected.', [
                'notification_type' => $request->input('notification_type'),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or missing authentication token.',
            ], 401);
        }

        $payload            = $request->all();
        $notificationType   = $payload['notification_type'] ?? null;
        $consignmentId      = $payload['consignment_id'] ?? null;

        if (! $consignmentId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid consignment ID.',
            ], 422);
        }

        $order = Order::where('consignment_id', $consignmentId)
            ->where('courier', 'steadfast')
            ->first();

        if (! $order) {
            Log::info('Steadfast webhook: no matching order for consignment ' . $consignmentId);

            return response()->json([
                'status'  => 'success',
                'message' => 'Webhook received successfully.',
            ]);
        }

        match ($notificationType) {
            'delivery_status' => $this->applyDeliveryStatus($order, $payload),
            'tracking_update'  => $this->applyTrackingUpdate($order, $payload),
            default            => Log::info('Steadfast webhook: unknown notification_type', ['type' => $notificationType]),
        };

        return response()->json([
            'status'  => 'success',
            'message' => 'Webhook received successfully.',
        ]);
    }

    private function applyDeliveryStatus(Order $order, array $payload): void
    {
        $courierStatus = strtolower((string) ($payload['status'] ?? 'unknown'));

        $updates = ['courier_status' => $courierStatus];

        if (! empty($payload['cod_amount']) && $order->payment_method === 'cod' && $courierStatus === 'delivered') {
            $updates['payment_status'] = 'paid';
        }

        $newStatus = self::STATUS_MAP[$courierStatus] ?? null;
        if ($newStatus && $order->status !== $newStatus) {
            $updates['status'] = $newStatus;
        }

        // Finished parcels now await a payout from Steadfast (steadfast:sync-payouts flips them to paid).
        if (in_array($courierStatus, ['delivered', 'partial_delivered', 'cancelled'], true)
            && $order->courier_payout_status !== 'paid') {
            $updates['courier_payout_status'] = 'unpaid';
        }

        if ($courierStatus === 'delivered' && isset($payload['cod_amount']) && is_numeric($payload['cod_amount'])) {
            $updates['courier_collected_amount'] = round((float) $payload['cod_amount'], 2);
        }

        $order->update($updates);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $newStatus ?? $order->status,
            'note'       => 'Steadfast webhook: ' . $courierStatus . (! empty($payload['tracking_message']) ? ' — ' . $payload['tracking_message'] : ''),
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

    private function applyTrackingUpdate(Order $order, array $payload): void
    {
        // Tracking updates don't change delivery/order status — just log
        // the courier's tracking message for visibility in order history.
        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $order->status,
            'note'       => 'Steadfast tracking: ' . ($payload['tracking_message'] ?? 'Update received'),
            'created_at' => now(),
        ]);
    }
}
