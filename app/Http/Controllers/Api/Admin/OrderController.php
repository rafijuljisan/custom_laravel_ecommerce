<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\OrderResource;
use App\Http\Resources\Admin\OrderListResource;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\FraudList;
use App\Models\OrderNote;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use App\Services\AnalyticsService;
use App\Services\OrderNoteNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search'         => 'nullable|string|max:255',
            'status'         => ['nullable', Rule::in(array_keys(Order::STATUS_META))],
            'flagged'        => 'nullable|boolean',
            'method'         => 'nullable|string|max:50',
            'courier'        => 'nullable|string|max:50',
            'channel'        => 'nullable|string|max:50',
            'date_start'     => 'nullable|date',
            'date_end'       => 'nullable|date|after_or_equal:date_start',
            'order_limit'    => ['nullable', Rule::in(['lt500', '500-1000', '1000-5000', 'gt5000'])],
            'sort_field'     => ['nullable', Rule::in(['created_at', 'total', 'status', 'customer_name', 'order_number', 'payment_method'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'       => 'nullable|integer|min:1|max:50',
        ]);

        $filters = $validated;

        // Follow Dhaka calendar days for the mobile app's date filter.
        if (! empty($validated['date_start']) || ! empty($validated['date_end'])) {
            [$from, $to] = Order::dhakaBounds($validated['date_start'] ?? null, $validated['date_end'] ?? null);

            unset($filters['date_start'], $filters['date_end']);
            $filters['created_from'] = $from;
            $filters['created_to']   = $to;
        }

        $orders = Order::with(['items', 'shippingZone', 'latestTrackingEvent'])
            ->adminFilter($filters)
            ->orderBy($validated['sort_field'] ?? 'created_at', $validated['sort_direction'] ?? 'desc')
            ->paginate($validated['per_page'] ?? 15);

        return OrderListResource::collection($orders);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user']);

        return new OrderResource($order);
    }

    /**
     * Mirrors OrderShow::updateOrderDetails() — same validation rules,
     * same nullable-vs-required fields (shipping_address is required,
     * matching the orders.shipping_address varchar(255) column).
     */
    public function updateCustomer(Request $request, Order $order)
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'nullable|email|max:255',
            'phone'   => 'nullable|string|max:20',
            'address' => 'required|string|max:255',
            'city'    => 'nullable|string|max:100',
            'postal'  => 'nullable|string|max:100',
        ]);

        $order->update([
            'customer_name'    => trim($validated['name']),
            'customer_email'   => $validated['email'] ?: null,
            'customer_phone'   => $validated['phone'] ?: null,
            'shipping_address' => $validated['address'],
            'city'             => $validated['city'] ?: null,
            'postal_code'      => $validated['postal'] ?: null,
        ]);

        return new OrderResource(
            $order->fresh(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user'])
        );
    }

    /**
     * Mirrors OrderShow::addNote() — posting requires 'orders.edit', same as web.
     * The 'orders.notes' route-level gate below only requires view access, so this
     * extra check keeps write access exactly as strict as the web admin's.
     */
    public function addNote(Request $request, Order $order)
    {
        abort_unless($request->user()->can('orders.edit'), 403);

        $validated = $request->validate([
            'body' => 'required|string|max:2000',
        ]);

        $note = OrderNote::create([
            'order_id' => $order->id,
            'user_id'  => $request->user()->id,
            'body'     => trim($validated['body']),
        ]);

        app(OrderNoteNotificationService::class)->notifyNoteAdded($note);

        return new OrderResource(
            $order->fresh(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user'])
        );
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUS_META))],
            'note'   => 'nullable|string|max:500',
        ]);

        if ($order->status !== $validated['status']) {
            $order->update(['status' => $validated['status']]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $validated['status'],
                'note'       => $validated['note'] ?? 'Status updated via mobile app',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), $validated['status']);
        }

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    public function updatePaymentStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['unpaid', 'paid', 'refunded'])],
        ]);

        $order->update(['payment_status' => $validated['status']]);

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    public function updateTracking(Request $request, Order $order)
    {
        $validated = $request->validate([
            'tracking_number' => 'nullable|string|max:100',
            'tracking_url'    => 'nullable|url|max:500',
        ]);

        $order->update([
            'tracking_number' => $validated['tracking_number'] ?? null,
            'tracking_url'    => $validated['tracking_url'] ?? null,
        ]);

        // Auto-advance to 'shipped' the first time a tracking number is added,
        // mirroring the web admin's behavior exactly.
        if (
            ! empty($validated['tracking_number']) &&
            ! in_array($order->status, ['shipped', 'delivered', 'cancelled'])
        ) {
            $order->update(['status' => 'shipped']);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'shipped',
                'note'       => 'Marked as shipped after tracking number added via mobile app',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), 'shipped');
        }

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    /**
     * Mirrors Orders::confirmPurchase() — row-locked so a double-tap can never
     * send the Meta Purchase event twice for the same order.
     */
    public function confirmPurchase(Order $order)
    {
        try {
            $alreadySent = DB::transaction(function () use ($order) {
                $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);

                if (! empty($locked->fb_purchase_sent_at)) {
                    return true;
                }

                AnalyticsService::trackPurchase($locked, force: false, confirmedByUserId: auth()->id());

                return false;
            });
        } catch (\Throwable $e) {
            Log::error('Purchase confirm failed', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Purchase event failed: ' . $e->getMessage()], 422);
        }

        if ($alreadySent) {
            return response()->json(['message' => 'Purchase event was already sent for this order.'], 409);
        }

        return new OrderResource(
            $order->fresh(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy'])
        );
    }

    public function resendPurchase(Order $order)
    {
        $order->load('items');

        try {
            AnalyticsService::trackPurchase($order, force: true, confirmedByUserId: auth()->id());
        } catch (\Throwable $e) {
            Log::error('Purchase resend failed', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Purchase event failed: ' . $e->getMessage()], 422);
        }

        return new OrderResource(
            $order->fresh(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy'])
        );
    }

    /**
     * Combined "Cancel Order / Flag Fraud" danger-zone action — mirrors
     * Orders::cancelAndFlagOrder() + Orders::markAsFraud() exactly: cancels
     * the order, logs the status change, marks it fraud, and blacklists
     * the customer's phone number.
     */
    public function cancelAndFlagFraud(Order $order)
    {
        $order->update(['status' => 'cancelled']);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'cancelled',
            'note'       => 'Cancelled and flagged as fraud by admin (mobile app)',
            'created_at' => now(),
        ]);

        $order->update([
            'fraud_status'     => 'fraud',
            'fraud_checked_at' => now(),
            'is_flagged'       => true,
            'flag_reasons'     => array_values(array_unique(array_merge(
                $order->flag_reasons ?? [],
                ['Manually marked as fraud by admin.']
            ))),
        ]);

        if ($order->customer_phone) {
            FraudList::updateOrCreate(
                ['type' => 'phone', 'value' => $this->normalizePhone($order->customer_phone)],
                [
                    'list_type'  => 'blacklist',
                    'reason'     => 'Auto-added: marked as fraud on order #' . ($order->order_number ?? $order->id),
                    'created_by' => auth()->id(),
                ]
            );
        }

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    /**
     * Same normalization Orders::normalizePhone() uses, kept identical here
     * so a blacklisted number always matches regardless of which surface
     * (web admin or mobile app) created the block.
     */
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    /**
     * Mirrors Orders::scheduleOrder() exactly, including the "must be in the
     * future" guard — returned as a 422 instead of a flash message.
     */
    public function scheduleOrder(Request $request, Order $order)
    {
        $validated = $request->validate([
            'ship_after' => 'required|date',
            'note'       => 'nullable|string|max:500',
        ]);

        $shipAfter = \Illuminate\Support\Carbon::parse($validated['ship_after']);

        if ($shipAfter->isPast()) {
            return response()->json(['message' => 'Ship date must be in the future.'], 422);
        }

        $order->update(['status' => 'scheduled', 'ship_after' => $shipAfter]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'scheduled',
            'note'       => 'Scheduled to ship on ' . $shipAfter->format('d M Y, h:i A')
                . (! empty($validated['note']) ? " — {$validated['note']}" : ''),
            'created_at' => now(),
        ]);

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    public function releaseScheduledOrder(Order $order)
    {
        if ($order->status !== 'scheduled') {
            return response()->json(['message' => 'Order is not currently scheduled.'], 422);
        }

        $order->update(['status' => 'pending', 'ship_after' => null]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Released from schedule manually via mobile app',
            'created_at' => now(),
        ]);

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    public function putOnHold(Request $request, Order $order)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($order->status === 'on_hold') {
            return response()->json(['message' => 'Order is already on hold.'], 422);
        }

        $order->update([
            'previous_status' => $order->status,
            'status'          => 'on_hold',
            'hold_reason'     => $validated['reason'],
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'on_hold',
            'note'       => 'Put on hold: ' . $validated['reason'],
            'created_at' => now(),
        ]);

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    public function releaseHold(Order $order)
    {
        if ($order->status !== 'on_hold') {
            return response()->json(['message' => 'Order is not currently on hold.'], 422);
        }

        $restoreTo = $order->previous_status ?: 'pending';

        $order->update([
            'status'          => $restoreTo,
            'previous_status' => null,
            'hold_reason'     => null,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $restoreTo,
            'note'       => 'Released from hold, restored to ' . $restoreTo,
            'created_at' => now(),
        ]);

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    private function sendStatusNotification(Order $order, string $status): void
    {
        if (! $order->customer_email) {
            return;
        }

        $notificationClass = match ($status) {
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
