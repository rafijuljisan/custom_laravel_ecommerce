<?php

namespace App\Http\Controllers;

use App\Models\CourierTrackingEvent;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CourierNoteNotification;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use App\Services\ReturnRequestService;
use App\Services\SteadfastWebhookEventHandler;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SteadfastWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $expectedToken = (string) Setting::get('steadfast_webhook_token');
        $authHeader    = (string) $request->header('Authorization', '');
        $receivedToken = str_starts_with($authHeader, 'Bearer ')
            ? substr($authHeader, 7)
            : $authHeader;
        $signature     = (string) $request->header('X-Signature', '');

        if ($expectedToken === ''
            || ! hash_equals($expectedToken, $receivedToken)
            || ($signature !== '' && ! hash_equals(hash_hmac('sha256', $request->getContent(), $expectedToken), $signature))) {
            Log::warning('Steadfast webhook: authentication failed — request rejected.', [
                'notification_type' => $request->input('notification_type'),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid or missing authentication.',
            ], 401);
        }

        $key      = (string) $request->header('Idempotency-Key', '');
        $cacheKey = $key !== '' ? 'steadfast_webhook:' . sha1($key) : null;

        if ($cacheKey && ! Cache::add($cacheKey, true, now()->addDays(2))) {
            return $this->received();
        }

        try {
            return $this->process($request->all());
        } catch (\Throwable $e) {
            // Let Steadfast's retry run again.
            if ($cacheKey) {
                Cache::forget($cacheKey);
            }

            throw $e;
        }
    }

    private function process(array $payload)
    {
        $notificationType = (string) ($payload['notification_type'] ?? '');

        // Pickup and account events carry no consignment_id.
        if ($notificationType === 'pickup_request') {
            try {
                \App\Services\SteadfastPickupWebhookHandler::handle($payload);
            } catch (\Throwable $e) {
                Log::warning('Steadfast webhook: pickup_request not saved — ' . $e->getMessage());
            }

            return $this->received();
        }

        $events = app(SteadfastWebhookEventHandler::class);

        if (in_array($notificationType, SteadfastWebhookEventHandler::ACCOUNT_EVENTS, true)) {
            $events->handleAccountEvent($notificationType, $payload);

            return $this->received();
        }

        $consignmentId = $payload['consignment_id'] ?? null;

        if (! $consignmentId || ! is_scalar($consignmentId)) {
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

            return $this->received();
        }

        Log::debug('Steadfast webhook payload', ['payload' => $payload]);

        $this->captureTrackingUrl($order, $payload);

        match ($notificationType) {
            'delivery_status'    => $this->applyDeliveryStatus($order, $payload),
            'tracking_update'    => $this->applyTrackingUpdate($order, $payload),
            'return_request'     => $this->applyReturnRequest($order, $payload),
            'consignment_update' => $events->consignmentUpdate($order, $payload),
            'cancel_request'     => $events->cancelRequest($order, $payload),
            default              => Log::info('Steadfast webhook: unknown notification_type', ['type' => $notificationType]),
        };

        return $this->received();
    }

    private function received()
    {
        return response()->json([
            'status'  => 'success',
            'message' => 'Webhook received successfully.',
        ]);
    }

    /**
     * If any webhook field holds a Steadfast link and the order has none stored,
     * save it. Does nothing when Steadfast doesn't send one.
     */
    private function captureTrackingUrl(Order $order, array $payload): void
    {
        if ($order->tracking_url) {
            return;
        }

        $found = null;

        array_walk_recursive($payload, function ($value) use (&$found) {
            if ($found === null
                && is_string($value)
                && preg_match('#^https://([a-z0-9-]+\.)?steadfast\.com\.bd/tl/#i', $value)) {
                $found = $value;
            }
        });

        if ($found) {
            $order->update(['tracking_url' => mb_substr($found, 0, 500)]);
        }
    }

    private function applyDeliveryStatus(Order $order, array $payload): void
    {
        $courierStatus = strtolower((string) ($payload['status'] ?? 'unknown'));

        $updates = ['courier_status' => $courierStatus];

        // Delivered != paid. For COD, the courier still holds the cash until a payout is
        // settled to us, so payment_status is NOT touched here. It becomes "paid" only when
        // the courier payout/settlement is posted, or when an admin marks it paid manually.

        // Finished parcels now await a payout from Steadfast (steadfast:sync-payouts flips them to paid).
        if (in_array($courierStatus, ['delivered', 'partial_delivered', 'cancelled'], true)
            && $order->courier_payout_status !== 'paid') {
            $updates['courier_payout_status'] = 'unpaid';
        }

        // Partial delivery: cod_amount is the amount actually collected (e.g. 599 -> 121).
        if (in_array($courierStatus, ['delivered', 'partial_delivered'], true)
            && isset($payload['cod_amount']) && is_numeric($payload['cod_amount'])) {
            $updates['courier_collected_amount'] = round((float) $payload['cod_amount'], 2);
        }

        $isNewProblem = in_array($courierStatus, ['cancelled', 'partial_delivered'], true)
            && $order->courier_status !== $courierStatus;

        // Steadfast took back a "delivered" mark. The status stays; staff must check.
        $isReset = $courierStatus === 'pending'
            && $order->status === 'delivered'
            && $order->courier_status !== 'pending';

        $order->update($updates);

        if ($isNewProblem || $isReset) {
            app(SteadfastWebhookEventHandler::class)->notifyAdmins(
                $order,
                $isReset
                    ? 'Steadfast reset a delivered parcel to pending. Check before settling.'
                    : 'Steadfast: parcel ' . str_replace('_', ' ', $courierStatus)
            );
        }

        // Config-driven: delivered -> delivered, partial_delivered/cancelled -> returning,
        // pending -> shipped (Steadfast only), in_review/unknown -> null (leave the status alone).
        $this->applyTransition(
            $order,
            Order::resolveCourierStatusFor('steadfast', $courierStatus),
            'Steadfast webhook: ' . $courierStatus
                . (! empty($payload['tracking_message']) ? ' — ' . $payload['tracking_message'] : '')
        );
    }

    /**
     * Steadfast "return_request" event: keeps the order status/history in step
     * and alerts admins. Safe against Steadfast retries (apply() ignores a
     * repeat of the same request id + status).
     */
    private function applyReturnRequest(Order $order, array $payload): void
    {
        $returnRequest = [
            'id'             => $payload['return_request_id'] ?? null,
            'status'         => $payload['status'] ?? null,
            'reason'         => $payload['reason'] ?? null,
            'consignment_id' => $payload['consignment_id'] ?? null,
        ];

        if ($returnRequest['id'] === null || $returnRequest['status'] === null) {
            Log::warning('Steadfast webhook: return_request missing id/status', ['payload' => $payload]);

            return;
        }

        app(ReturnRequestService::class)->apply($order, $returnRequest, notify: true);
    }

    /**
     * false = every new Steadfast tracking message alerts admins.
     * true  = only "Rider note…" messages do.
     */
    private const NOTIFY_ONLY_RIDER_NOTES = true;

    /**
     * Bell + push for every admin. Runs only for a newly stored tracking event,
     * so Steadfast retries never notify twice. Never allowed to fail the webhook.
     */
    private function notifyAdminsOfCourierNote(Order $order, string $message): void
    {
        $isRiderNote = str_starts_with(strtolower($message), 'rider note');

        if (self::NOTIFY_ONLY_RIDER_NOTES && ! $isRiderNote) {
            return;
        }

        try {
            User::where('is_admin', true)
                ->get()
                ->each(fn ($admin) => $admin->notify(new CourierNoteNotification($order, $message, $isRiderNote)));
        } catch (\Throwable $e) {
            Log::warning('Steadfast webhook: courier note notification skipped — ' . $e->getMessage(), ['order' => $order->id]);
        }
    }

    private function applyTrackingUpdate(Order $order, array $payload): void
    {
        $message = trim((string) ($payload['tracking_message'] ?? ''));

        if ($message === '') {
            return;
        }

        $eventAt = null;
        if (! empty($payload['updated_at'])) {
            try {
                $eventAt = Carbon::parse($payload['updated_at']);
            } catch (\Throwable $e) {
                $eventAt = null;
            }
        }

        // Same message at the same timestamp = webhook retry. Without a timestamp
        // we can only dedupe on the message text itself.
        $hash = sha1(mb_strtolower($message) . '|' . ($eventAt?->toIso8601String() ?? ''));

        try {
            $event = CourierTrackingEvent::firstOrCreate(
                ['order_id' => $order->id, 'message_hash' => $hash],
                [
                    'courier'        => 'steadfast',
                    'message'        => $message,
                    'event_at'       => $eventAt ?? now(),
                    'derived_status' => Order::resolveSteadfastTracking($message),
                ]
            );
        } catch (QueryException $e) {
            // Two identical webhooks raced; the other one won.
            return;
        }

        if (! $event->wasRecentlyCreated) {
            return;
        }

        $this->notifyAdminsOfCourierNote($order, $message);

        $this->applyTransition($order, $event->derived_status, 'Steadfast tracking: ' . $message);
    }

    /**
     * Writes one history row and, only when Order::courierTransitionTo() allows it
     * (booked, not manually cancelled/held, forward-only), moves the internal status.
     */
    private function applyTransition(Order $order, ?string $resolved, string $note): void
    {
        $newStatus = null;

        DB::transaction(function () use ($order, $resolved, $note, &$newStatus) {
            $locked    = Order::lockForUpdate()->findOrFail($order->id);
            $newStatus = $locked->courierTransitionTo($resolved);

            if ($newStatus) {
                $locked->update(['status' => $newStatus]);
            }

            OrderStatusHistory::create([
                'order_id'   => $locked->id,
                'status'     => $newStatus ?? $locked->status,
                'note'       => $note,
                'created_at' => now(),
            ]);
        });

        if (! $newStatus) {
            return;
        }

        $order->refresh();

        if (! $order->customer_email) {
            return;
        }

        // An automatic "shipped" sends no email; only delivery is emailed.
        $notificationClass = match ($newStatus) {
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if ($notificationClass) {
            try {
                Notification::route('mail', $order->customer_email)
                    ->notify(new $notificationClass($order));
            } catch (\Throwable $e) {
                Log::warning('Steadfast webhook: notification failed — ' . $e->getMessage());
            }
        }
    }
}
