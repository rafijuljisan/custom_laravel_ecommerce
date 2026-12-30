<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Exceptions\CourierBookingException;
use App\Models\Finance\OrderFinance;
use App\Services\CourierBookingService;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\Admin\OrderResource;
use App\Http\Resources\Admin\OrderListResource;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\FraudList;
use App\Models\OrderNote;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use App\Services\AnalyticsService;
use App\Services\CourierService;
use App\Services\FraudCheckService;
use App\Services\OrderNoteNotificationService;
use App\Services\ReturnRequestService;
use App\Services\TrafficSource;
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
            'source'         => 'nullable|string|max:40', // a TrafficSource key, or 'unknown'
            'date_start'     => 'nullable|date',
            'date_end'       => 'nullable|date|after_or_equal:date_start',
            'order_limit'    => ['nullable', Rule::in(['lt500', '500-1000', '1000-5000', 'gt5000'])],
            'sort_field'     => ['nullable', Rule::in(['created_at', 'total', 'status', 'customer_name', 'order_number', 'payment_method'])],
            'sort_direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page'       => 'nullable|integer|min:1|max:50',
        ]);

        $validated += $request->validate(\App\Services\Admin\OrderListFilters::rules());

        // Search is applied by OrderListFilters, which also covers courier references.
        $filters = Arr::except($validated, ['search']);

        // Follow Dhaka calendar days for the mobile app's date filter.
        if (! empty($validated['date_start']) || ! empty($validated['date_end'])) {
            [$from, $to] = Order::dhakaBounds($validated['date_start'] ?? null, $validated['date_end'] ?? null);

            unset($filters['date_start'], $filters['date_end']);
            $filters['created_from'] = $from;
            $filters['created_to']   = $to;
        }

        $query = Order::with(['items', 'shippingZone', 'latestTrackingEvent', 'confirmedBy:id,name'])
            ->adminFilter($filters);

        app(\App\Services\Admin\OrderListFilters::class)->apply($query, $validated);

        $orders = $query
            ->orderBy($validated['sort_field'] ?? 'created_at', $validated['sort_direction'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 15);

        app(\App\Services\Admin\OrderListBadges::class)->attach($orders->getCollection());

        if ($request->user()->can('orders.edit')) {
            // One service instance for the page, so the district list is loaded once.
            $oneClick = app(\App\Services\SteadfastOneClickService::class);

            $orders->getCollection()->each(
                fn (Order $order) => $order->setAttribute('one_click', $oneClick->toApi($order))
            );
        }

        return OrderListResource::collection($orders);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user']);

        // Same prev/next logic as OrderShow::render() — the app uses these for Newer / Older.
        return (new OrderResource($order))->additional([
            'meta' => [
                'newer_id' => Order::where('id', '>', $order->id)->orderBy('id')->value('id'),
                'older_id' => Order::where('id', '<', $order->id)->orderByDesc('id')->value('id'),
            ],
        ]);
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
            'phone'   => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && ! \App\Support\BdPhone::isValid((string) $value)) {
                    $fail('Enter a valid 11-digit mobile number, e.g. 01712345678.');
                }
            }],
            'address' => 'required|string|max:255',
            'city'    => 'nullable|string|max:100',
            'postal'  => 'nullable|string|max:100',
        ]);

        $phone      = $validated['phone'] ?? null;
        $oldAddress = trim((string) $order->shipping_address);

        $order->update([
            'customer_name'    => trim($validated['name']),
            'customer_email'   => $validated['email'] ?? null,
            'customer_phone'   => filled($phone) ? \App\Support\BdPhone::normalize($phone) : null,
            'shipping_address' => $validated['address'],
            'city'             => $validated['city'] ?? null,
            'postal_code'      => $validated['postal'] ?? null,
        ]);

        // A changed address needs a fresh AI location (does nothing when AI is off).
        if (! $order->courier && trim((string) $order->shipping_address) !== $oldAddress) {
            app(\App\Services\AddressAiService::class)->queue($order);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /**
     * Same field the web admin edits in OrderShow::updateOrderDetails() (orders.notes).
     * An empty value clears the note.
     */
    public function updateDeliveryNote(Request $request, Order $order)
    {
        $validated = $request->validate([
            'note' => 'nullable|string|max:500',
        ]);

        $note = trim((string) ($validated['note'] ?? ''));

        $order->update(['notes' => $note !== '' ? $note : null]);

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

    /**
     * IP geolocation + match verdict for the order page's "IP Location" card.
     * Same service as the web card. Results are cached for 30 days per IP.
     */
    public function ipLocation(Order $order)
    {
        if (! $order->ip_address) {
            return response()->json(['message' => 'No IP was recorded for this order.'], 422);
        }

        $service = app(\App\Services\IpGeolocationService::class);
        $geo     = $service->lookup($order->ip_address);

        if (($geo['status'] ?? '') !== 'success') {
            return response()->json(['message' => $geo['message'] ?? 'Could not look up this IP.'], 422);
        }

        $verdict = $service->compare($geo, $order);

        return response()->json(['data' => [
            'ip'           => $order->ip_address,
            'city'         => $geo['city'] ?? null,
            'region'       => $geo['regionName'] ?? null,
            'country'      => $geo['country'] ?? null,
            'country_code' => $geo['countryCode'] ?? null,
            'isp'          => $geo['isp'] ?? null,
            'lat'          => (float) ($geo['lat'] ?? 0),
            'lon'          => (float) ($geo['lon'] ?? 0),
            'mobile'       => (bool) ($geo['mobile'] ?? false),
            'proxy'        => (bool) ($geo['proxy'] ?? false),
            'hosting'      => (bool) ($geo['hosting'] ?? false),
            'level'        => $verdict['level'],
            'label'        => $verdict['label'],
            'notes'        => $verdict['notes'],
            'map_url'      => $verdict['map_url'],
        ]]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status'        => ['required', Rule::in(array_keys(Order::STATUS_META))],
            'note'          => 'nullable|string|max:500',
            // Required only when this request actually cancels the order.
            'cancel_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === 'cancelled' && $order->status !== 'cancelled'),
                'nullable', 'string', 'min:3', 'max:255',
            ],
            // Required only when this request actually puts the order on hold.
            'hold_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === 'on_hold' && $order->status !== 'on_hold'),
                'nullable', 'string', 'min:3', 'max:255',
            ],
        ]);

        if ($validated['status'] !== $order->status && ($validated['status'] === 'lost' || $order->status === 'lost')) {
            return $this->lostResponse();
        }

        if ($validated['status'] === 'on_hold' && $order->status !== 'on_hold') {
            $reason = trim($validated['hold_reason']);

            app(\App\Services\OrderStatusService::class)
                ->hold($order, $reason, 'Put on hold via mobile app: ' . $reason);

            return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
        }

        $isCancel     = $validated['status'] === 'cancelled';
        $cancelReason = $isCancel ? trim((string) ($validated['cancel_reason'] ?? $order->cancel_reason)) : null;

        if ($order->status !== $validated['status']) {
            $order->update([
                'status'        => $validated['status'],
                'cancel_reason' => $cancelReason !== '' ? $cancelReason : null,
            ]);

            // Same as web: direct deliveries have no courier sync, so flag the payout here
            // (never downgrade a paid one).
            if (
                $order->isDirectDelivery()
                && in_array($validated['status'], ['delivered', 'returned', 'cancelled'], true)
                && $order->courier_payout_status !== 'paid'
            ) {
                $order->update(['courier_payout_status' => 'unpaid']);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $validated['status'],
                'note'       => $isCancel
                    ? 'Cancelled via mobile app: ' . $cancelReason
                    : ($validated['note'] ?? 'Status updated via mobile app'),
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), $validated['status']);
        }

        return new OrderResource($order->fresh(['items.product', 'statusHistory', 'shippingZone']));
    }

    /** Mirrors OrderShow::updateTrafficSource(). */
    public function updateTrafficSource(Request $request, Order $order)
    {
        $validated = $request->validate([
            'source' => ['required', Rule::in(array_keys(TrafficSource::SOURCES))],
        ]);

        if ($order->traffic_source !== $validated['source']) {
            $old = TrafficSource::label($order->traffic_source);

            $order->update(['traffic_source' => $validated['source']]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $order->status,
                'note'       => 'Order source changed via mobile app: ' . $old . ' → ' . TrafficSource::label($validated['source']),
                'created_at' => now(),
            ]);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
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
            ! in_array($order->status, ['shipped', 'delivered', 'cancelled', 'lost'], true)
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
    public function cancelAndFlagFraud(Request $request, Order $order)
    {
        $validated = $request->validate([
            'cancel_reason' => 'required|string|min:3|max:255',
        ]);

        if ($order->status === 'lost') {
            return $this->lostResponse();
        }

        $reason = trim($validated['cancel_reason']);

        $order->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'cancelled',
            'note'       => 'Cancelled and flagged as fraud by admin (mobile app): ' . $reason,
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

        if ($order->status === 'lost') {
            return $this->lostResponse();
        }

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
            'reason' => 'required|string|min:3|max:255',
        ]);

        if ($order->status === 'on_hold') {
            return response()->json(['message' => 'Order is already on hold.'], 422);
        }

        if ($order->status === 'lost') {
            return $this->lostResponse();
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

    private const DETAIL_RELATIONS = [
        'items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user',
    ];

    /**
     * Mirrors OrderShow::recheckSteadfastHistory(). checkAndStore() saves the
     * result (or the error) on the order; failures come back as a 422 message.
     */
    public function recheckSteadfastHistory(Order $order)
    {
        if (! $order->customer_phone) {
            return response()->json(['message' => 'This order has no phone number.'], 422);
        }

        try {
            // fresh: true so an explicit Re-check never returns the 6-hour cached result.
            app(CourierService::class)->steadfast()->checkAndStore($order, fresh: true);
        } catch (\Throwable $e) {
            Log::warning('Steadfast history check failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Steadfast history check failed: ' . $e->getMessage()], 422);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /** Mirrors OrderShow::runFraudCheck(). */
    public function runFraudCheck(Order $order)
    {
        if (! $order->customer_phone) {
            return response()->json(['message' => 'This order has no phone number.'], 422);
        }

        try {
            $result = app(FraudCheckService::class)->check($order->customer_phone);
        } catch (\Throwable $e) {
            Log::warning('Fraud check failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Fraud check failed: ' . $e->getMessage()], 422);
        }

        $order->update([
            'fraud_status'     => $result['status'],
            'fraud_score'      => $result['score'],
            'fraud_data'       => $result['raw'],
            'fraud_checked_at' => now(),
        ]);

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /**
     * Mirrors OrderShow::markAsFraud() with blacklisting on (the web default):
     * flags the order and blacklists the phone, but does NOT cancel the order.
     */
    public function markAsFraud(Order $order)
    {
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

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /** Mirrors OrderShow::markAsSafe(). */
    public function markAsSafe(Order $order)
    {
        $order->update([
            'fraud_status'     => 'safe',
            'fraud_checked_at' => now(),
        ]);

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /** Mirrors OrderShow::unflagOrder(). */
    public function unflagOrder(Order $order)
    {
        $order->update([
            'is_flagged'   => false,
            'flag_reasons' => null,
        ]);

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    // ---------------------------------------------------------------
    // Direct delivery (no courier)
    // ---------------------------------------------------------------

    /** Mirrors OrderShow::markDirectDelivery(). */
    public function markDirectDelivery(Request $request, Order $order)
    {
        $validated = $request->validate([
            'note' => 'nullable|string|max:200',
        ]);

        $note = trim((string) ($validated['note'] ?? ''));

        try {
            DB::transaction(function () use ($order, $note) {
                // Row lock: blocks a concurrent courier booking / second device.
                $locked = Order::lockForUpdate()->findOrFail($order->id);

                if ($locked->courier) {
                    throw new \DomainException('This order is already booked with ' . ucfirst($locked->courier) . '.');
                }

                if ($locked->isDirectDelivery()) {
                    throw new \DomainException('This order is already set to Direct Delivery.');
                }

                if (! in_array($locked->status, ['pending', 'processing'], true)) {
                    throw new \DomainException('Direct delivery can only be set while the order is Pending or Processing.');
                }

                $locked->update([
                    'delivery_method' => Order::DELIVERY_DIRECT,
                    'status'          => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $locked->id,
                    'status'     => 'processing',
                    'note'       => 'Direct delivery selected (no courier) via mobile app'
                        . ($note !== '' ? " — {$note}" : ''),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Direct delivery set failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not set direct delivery: ' . $e->getMessage()], 422);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /** Mirrors OrderShow::revertDirectDelivery(). */
    public function revertDirectDelivery(Order $order)
    {
        if (! $order->isDirectDelivery()) {
            return response()->json(['message' => 'This order is not set to Direct Delivery.'], 422);
        }

        if ($order->status !== 'processing') {
            return response()->json(['message' => 'Direct delivery can only be undone while the order is Processing.'], 422);
        }

        $order->update([
            'delivery_method' => null,
            'status'          => 'pending',
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Direct delivery undone via mobile app, back to pending',
            'created_at' => now(),
        ]);

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    // ---------------------------------------------------------------
    // Order items: quantity & manual price (discount)
    // ---------------------------------------------------------------

    /** Statuses in which items may still be edited (and only while no courier is booked). */
    public const EDITABLE_ITEM_STATUSES = ['pending', 'scheduled', 'on_hold', 'processing'];

    /** Column on the products table holding available stock — same as OrderShow::STOCK_COLUMN. */
    private const STOCK_COLUMN = 'stock_quantity';

    /**
     * Mirrors OrderShow::updateOrderItems(): row-locked transaction, stock
     * adjustment, existing discount preserved, internal note + status history.
     */
    public function updateItems(Request $request, Order $order)
    {
        $validated = $request->validate([
            'items'              => 'required|array|min:1',
            'items.*.id'         => 'required|integer',
            'items.*.quantity'   => 'required|integer|min:1|max:9999',
            'items.*.unit_price' => 'required|numeric|min:0|max:9999999',
        ]);

        $edits = collect($validated['items'])->keyBy(fn ($i) => (int) $i['id']);
        $user  = $request->user();

        try {
            DB::transaction(function () use ($order, $edits, $user) {
                $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);

                if (empty($locked->courier) === false || ! in_array($locked->status, self::EDITABLE_ITEM_STATUSES, true)) {
                    throw new \DomainException('Items can no longer be edited for this order.');
                }

                // Keep any pre-existing discount (e.g. coupon) intact.
                $existingDiscount = max(
                    0.0,
                    (float) $locked->subtotal + (float) $locked->shipping_cost - (float) $locked->total
                );

                $changes     = [];
                $noteLines   = [];
                $newSubtotal = 0.0;

                foreach ($locked->items as $item) {
                    $edit     = $edits->get($item->id);
                    $oldQty   = (int) $item->quantity;
                    $oldPrice = (float) $item->unit_price;
                    $newQty   = $edit ? (int) $edit['quantity'] : $oldQty;
                    $newPrice = $edit ? round((float) $edit['unit_price'], 2) : $oldPrice;

                    $qtyChanged   = $newQty !== $oldQty;
                    $priceChanged = abs($newPrice - $oldPrice) > 0.004;
                    $lineSubtotal = round($newQty * $newPrice, 2);

                    if ($qtyChanged) {
                        $this->adjustStock($item, $newQty - $oldQty);
                    }

                    if ($qtyChanged || $priceChanged) {
                        $item->update([
                            'quantity'   => $newQty,
                            'unit_price' => $newPrice,
                            'subtotal'   => $lineSubtotal,
                        ]);

                        $parts  = [];
                        $detail = [];

                        if ($qtyChanged) {
                            $parts[]  = "qty {$oldQty}→{$newQty}";
                            $detail[] = "Quantity: {$oldQty} → {$newQty}";
                        }
                        if ($priceChanged) {
                            $parts[]  = 'price ৳' . number_format($oldPrice, 2) . '→৳' . number_format($newPrice, 2);
                            $detail[] = 'Unit price: ৳' . number_format($oldPrice, 2) . ' → ৳' . number_format($newPrice, 2);
                        }

                        $changes[]   = $item->product_name . ' (' . implode(', ', $parts) . ')';
                        $label       = $item->product_name . ($item->variant_name ? " ({$item->variant_name})" : '');
                        $noteLines[] = "• {$label} — " . implode(' | ', $detail);
                    }

                    $newSubtotal += $lineSubtotal;
                }

                if (empty($changes)) {
                    return;
                }

                $newSubtotal = round($newSubtotal, 2);
                $newTotal    = max(0.0, round($newSubtotal + (float) $locked->shipping_cost - $existingDiscount, 2));
                $oldTotal    = (float) $locked->total;

                $locked->update([
                    'subtotal' => $newSubtotal,
                    'total'    => $newTotal,
                ]);

                OrderNote::create([
                    'order_id' => $locked->id,
                    'user_id'  => $user->id,
                    'body'     => \Illuminate\Support\Str::limit(
                        'Items edited by ' . ($user->name ?? 'Admin') . " (mobile app):\n"
                        . implode("\n", $noteLines)
                        . "\nOrder total: ৳" . number_format($oldTotal, 2) . ' → ৳' . number_format($newTotal, 2),
                        2000,
                        '…'
                    ),
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $locked->id,
                    'status'     => $locked->status,
                    'note'       => \Illuminate\Support\Str::limit(
                        'Items edited via mobile app: ' . implode('; ', $changes),
                        250
                    ),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Order item edit failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not update items: ' . $e->getMessage()], 422);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /**
     * Same as OrderShow::adjustStock(): $diff > 0 deducts stock, $diff < 0 returns it.
     * Must be called inside a DB transaction.
     */
    private function adjustStock(\App\Models\OrderItem $item, int $diff): void
    {
        if ($diff === 0 || ! $item->product_id) {
            return;
        }

        $product = \App\Models\Product::lockForUpdate()->find($item->product_id);

        if (! $product || ! $product->track_stock) {
            return;
        }

        $column = self::STOCK_COLUMN;
        $stock  = (int) $product->{$column};

        if ($diff > 0 && $stock < $diff) {
            throw new \DomainException(
                "Not enough stock for \"{$item->product_name}\" (available: {$stock}, need {$diff} more)."
            );
        }

        $product->{$column} = $stock - $diff;
        $product->save();
    }

    // ---------------------------------------------------------------
    // Steadfast return requests
    // ---------------------------------------------------------------

    /** Mirrors OrderShow::requestReturn(). */
    public function requestReturn(Request $request, Order $order)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $reason = trim((string) ($validated['reason'] ?? ''));

        try {
            app(ReturnRequestService::class)->create($order, $reason !== '' ? $reason : null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Steadfast return request failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Return request failed: ' . $e->getMessage()], 422);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    /** Mirrors OrderShow::syncReturnRequest(). */
    public function syncReturnRequest(Order $order)
    {
        try {
            $returnRequest = app(ReturnRequestService::class)->sync($order);
        } catch (\Throwable $e) {
            Log::warning('Steadfast return request sync failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not fetch the return request: ' . $e->getMessage()], 422);
        }

        if (! $returnRequest) {
            return response()->json(['message' => 'No return request found for this parcel on Steadfast.'], 404);
        }

        return new OrderResource($order->fresh(self::DETAIL_RELATIONS));
    }

    // ---------------------------------------------------------------
    // Invoice (same PDF as the web admin)
    // ---------------------------------------------------------------

    /**
     * Reuses InvoiceController::download() so the PDF is identical to web.
     * That method checks auth() against the default guard, so point it at the
     * Sanctum guard for this request (the user is already authenticated and is_admin).
     */
    public function invoice(Order $order)
    {
        auth()->shouldUse('sanctum');

        return app(\App\Http\Controllers\InvoiceController::class)->download($order);
    }

    // ---------------------------------------------------------------
    // Bulk actions (mobile multi-select) & shipping labels
    // ---------------------------------------------------------------

    /** Max orders per bulk request. The app splits larger selections into chunks. */
    private const BULK_MAX = 100;

    /** Courier sync calls an external API per order, so each request stays small. */
    private const BULK_SYNC_MAX = 25;

    /** Max labels per PDF (mPDF time/memory). */
    private const LABEL_MAX = 50;

    /** Mirrors Orders::applyBulkStatus(). */
    public function bulkUpdateStatus(Request $request)
    {
        $validated = $request->validate([
            'ids'           => 'required|array|min:1|max:' . self::BULK_MAX,
            'ids.*'         => 'required|integer|distinct',
            'status'        => ['required', Rule::in(array_keys(Arr::except(Order::STATUS_META, 'lost')))],
            'cancel_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === 'cancelled'),
                'nullable', 'string', 'min:3', 'max:255',
            ],
            'hold_reason' => [
                Rule::requiredIf(fn () => $request->input('status') === 'on_hold'),
                'nullable', 'string', 'min:3', 'max:255',
            ],
        ]);

        $status       = $validated['status'];
        $cancelReason = $status === 'cancelled' ? trim((string) $validated['cancel_reason']) : null;
        $holdReason   = $status === 'on_hold' ? trim((string) $validated['hold_reason']) : null;
        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            if ($order->status === 'lost') {
                $skipped[] = $this->orderLabel($order) . ' (written off as lost)';
                continue;
            }

            if ($order->status === $status) {
                $skipped[] = $this->orderLabel($order)
                    . ' (already ' . (Order::STATUS_META[$status]['label'] ?? $status) . ')';
                continue;
            }

            try {
                $this->applyBulkStatus(
                    $order,
                    $status,
                    match (true) {
                        $cancelReason !== null => 'Bulk cancelled via mobile app: ' . $cancelReason,
                        $holdReason !== null   => \Illuminate\Support\Str::limit('Bulk hold via mobile app: ' . $holdReason, 250),
                        default                => 'Bulk status update via mobile app',
                    },
                    $cancelReason,
                    $holdReason
                );
                $done++;
            } catch (\Throwable $e) {
                Log::error('Bulk status update failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = $this->orderLabel($order) . ' (failed)';
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /**
     * Mirrors Orders::applyBulkMarkPaid(): non-COD orders are marked paid straight away;
     * COD orders only once the synced courier status looks delivered/settled.
     */
    public function bulkMarkPaid(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:' . self::BULK_MAX,
            'ids.*' => 'required|integer|distinct',
        ]);

        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            if ($order->payment_status === 'paid') {
                $skipped[] = $this->orderLabel($order) . ' (already paid)';
                continue;
            }

            if ($order->payment_method === 'cod' && ! $this->courierStatusLooksSettled($order->courier_status)) {
                $skipped[] = $this->orderLabel($order) . ' (COD not yet delivered/settled)';
                continue;
            }

            $order->update(['payment_status' => 'paid']);
            $done++;
        }

        return $this->bulkResponse($done, $skipped);
    }

    /** Mirrors Orders::applyBulkSync() (plus the courier payout flag OrderShow already sets). */
    public function bulkSyncCourier(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:' . self::BULK_SYNC_MAX,
            'ids.*' => 'required|integer|distinct',
        ]);

        @set_time_limit(180);

        $orders = Order::whereIn('id', $validated['ids'])
            ->whereNotNull('courier')
            ->where('courier', '!=', '')
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['message' => 'None of the selected orders have a courier booked.'], 422);
        }

        $done    = 0;
        $skipped = [];

        $notBooked = count($validated['ids']) - $orders->count();
        if ($notBooked > 0) {
            $skipped[] = "{$notBooked} order(s) have no courier booked";
        }

        foreach ($orders as $order) {
            try {
                $status = app(CourierService::class)->syncStatus($order);

                if (! $status) {
                    $skipped[] = $this->orderLabel($order) . ' (no status returned)';
                    continue;
                }

                $order->update(['courier_status' => $status]);

                $resolved = Order::resolveCourierStatusFor($order->courier, $status);

                // A finished parcel now awaits a payout from the courier (never downgrade a paid one).
                if (
                    in_array($resolved, ['delivered', 'returned', 'cancelled'], true)
                    && $order->courier_payout_status !== 'paid'
                ) {
                    $order->update(['courier_payout_status' => 'unpaid']);
                }

                // Guarded: booked only, never overrides manual cancel/hold, forward-only.
                $order->applyCourierTransition(
                    Order::resolveCourierStatusFor($order->courier, $status),
                    'Auto-updated from courier bulk sync (' . $status . ')'
                );

                $done++;
            } catch (\Throwable $e) {
                Log::error('Bulk courier sync failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = $this->orderLabel($order) . ' (sync failed)';
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /**
     * Thermal-label PDF for one or many orders. Delegates to the same method the
     * web admin uses, so the layout is identical.
     */
    public function labels(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:' . self::LABEL_MAX,
            'ids.*' => 'required|integer|distinct',
            'size'  => ['nullable', Rule::in(['2x3', '3x3'])],
        ]);

        if (! Order::whereIn('id', $validated['ids'])->exists()) {
            return response()->json(['message' => 'No matching orders found.'], 404);
        }

        // InvoiceController::thermalLabels() reads its input from the query string.
        $request->query->set('ids', implode(',', $validated['ids']));
        $request->query->set('size', $validated['size'] ?? '2x3');

        return app(\App\Http\Controllers\InvoiceController::class)->thermalLabels($request);
    }

        /** Mirrors Orders::applyBulkDispatch(), using the locked booking service. */
    public function bulkDispatch(Request $request, CourierBookingService $booking)
    {
        $validated = $request->validate([
            'ids'           => 'required|array|min:1|max:10',
            'ids.*'         => 'required|integer|distinct',
            'courier'       => ['required', Rule::in(['steadfast', 'redx', 'pathao'])],
            'district_name' => 'required_if:courier,steadfast|nullable|string|max:100',
            'thana_name'    => 'required_if:courier,steadfast|nullable|string|max:100',
        ]);

        @set_time_limit(180);

        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            if (! in_array($order->status, self::EDITABLE_ITEM_STATUSES, true)) {
                $skipped[] = $this->orderLabel($order) . ' (status cannot be dispatched)';
                continue;
            }

            try {
                $booking->book($order, $validated);
                $done++;
            } catch (ValidationException|CourierBookingException $e) {
                $skipped[] = $this->orderLabel($order) . ' (' . $e->getMessage() . ')';
            } catch (\Throwable $e) {
                Log::error('Bulk dispatch failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = $this->orderLabel($order) . ' (failed)';
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /** Books every matched order with its own district and thana. */
    public function bulkOneClick(Request $request, \App\Services\SteadfastOneClickService $oneClick)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:10',
            'ids.*' => 'required|integer|distinct',
        ]);

        @set_time_limit(180);

        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            try {
                $oneClick->book($order, null, 'mobile app bulk one-click');
                $done++;
            } catch (ValidationException|CourierBookingException $e) {
                $skipped[] = $this->orderLabel($order) . ' (' . $e->getMessage() . ')';
            } catch (\Throwable $e) {
                Log::error('Bulk one-click failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = $this->orderLabel($order) . ' (failed)';
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /** Mirrors Orders::applyBulkConfirmPurchase(). */
    public function bulkConfirmPurchase(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:25',
            'ids.*' => 'required|integer|distinct',
        ]);

        @set_time_limit(180);

        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            $label = $this->orderLabel($order);

            if (in_array($order->status, ['cancelled', 'lost'], true)) {
                $skipped[] = "{$label} ({$order->status})";
                continue;
            }

            if ($order->is_flagged || $order->fraud_status === 'fraud') {
                $skipped[] = "{$label} (flagged / fraud, confirm it individually)";
                continue;
            }

            try {
                $sent = DB::transaction(function () use ($order) {
                    $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);

                    if (! empty($locked->fb_purchase_sent_at)) {
                        return false;
                    }

                    AnalyticsService::trackPurchase($locked, force: false, confirmedByUserId: auth()->id());

                    return true;
                });

                if ($sent) {
                    $done++;
                } else {
                    $skipped[] = "{$label} (already sent)";
                }
            } catch (\Throwable $e) {
                Log::error('Bulk purchase confirm failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = "{$label} (failed)";
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /** Mirrors Orders::applyBulkMarkFraud(). */
    public function bulkMarkFraud(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:' . self::BULK_MAX,
            'ids.*' => 'required|integer|distinct',
        ]);

        $guard   = app(\App\Services\OrderFraudGuardService::class);
        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            $label = $this->orderLabel($order);

            try {
                if ($order->fraud_status === 'fraud') {
                    $skipped[] = "{$label} (already fraud)";
                    continue;
                }

                if ($guard->isWhitelisted((string) $order->customer_phone)) {
                    $skipped[] = "{$label} (whitelisted phone)";
                    continue;
                }

                DB::transaction(fn () => $this->markAsFraud($order));
                $done++;
            } catch (\Throwable $e) {
                Log::error('Bulk fraud marking failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = "{$label} (failed to save)";
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

    /** Mirrors Orders::bulkDelete(). Orders with finance records are kept. */
    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:' . self::BULK_MAX,
            'ids.*' => 'required|integer|distinct',
        ]);

        $orders  = Order::whereIn('id', $validated['ids'])->get();
        $locked  = OrderFinance::whereIn('order_id', $validated['ids'])->whereHas('items')->pluck('order_id')->all();
        $done    = 0;
        $skipped = $this->missingOrderNotes($validated['ids'], $orders);

        foreach ($orders as $order) {
            if (in_array($order->id, $locked)) {
                $skipped[] = $this->orderLabel($order) . ' (has finance records, cancel it instead)';
                continue;
            }

            try {
                // Model delete, so the Activity Log records it.
                DB::transaction(fn () => $order->delete());
                $done++;
            } catch (\Throwable $e) {
                Log::error('Bulk delete failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = $this->orderLabel($order) . ' (failed)';
            }
        }

        return $this->bulkResponse($done, $skipped);
    }

        /** A4 sheet of labels. Same PDF and 300-order limit as the web admin. */
    public function labelsA4(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:300',
            'ids.*' => 'required|integer|distinct',
            'size'  => ['nullable', Rule::in(['2x3', '3x3'])],
        ]);

        if (! Order::whereIn('id', $validated['ids'])->exists()) {
            return response()->json(['message' => 'No matching orders found.'], 404);
        }

        @set_time_limit(180);

        // InvoiceController::thermalLabelsA4() reads its input from the query string.
        $request->query->set('ids', implode(',', $validated['ids']));
        $request->query->set('size', $validated['size'] ?? '2x3');

        return app(\App\Http\Controllers\InvoiceController::class)->thermalLabelsA4($request);
    }

    /** Status change used by the bulk actions: history + direct-delivery payout flag + customer mail. */
    private function applyBulkStatus(Order $order, string $status, string $note, ?string $cancelReason = null, ?string $holdReason = null): void
    {
        DB::transaction(function () use ($order, $status, $note, $cancelReason, $holdReason) {
            $attributes = [
                'status'          => $status,
                'cancel_reason'   => $status === 'cancelled' ? $cancelReason : null,
                'previous_status' => $status === 'on_hold' ? $order->status : null,
                'hold_reason'     => $status === 'on_hold' ? $holdReason : null,
            ];

            if (! in_array($status, ['scheduled', 'on_hold'], true)) {
                $attributes['ship_after'] = null;
            }

            $order->update($attributes);

            // Same rule as updateStatus(): direct deliveries have no courier sync to flag the payout.
            if (
                $order->isDirectDelivery()
                && in_array($status, ['delivered', 'returned', 'cancelled'], true)
                && $order->courier_payout_status !== 'paid'
            ) {
                $order->update(['courier_payout_status' => 'unpaid']);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $status,
                'note'       => $note,
                'created_at' => now(),
            ]);
        });

        // A mail failure must never undo or abort the batch.
        try {
            $this->sendStatusNotification($order->fresh(), $status);
        } catch (\Throwable $e) {
            Log::warning('Bulk status notification failed (API): ' . $e->getMessage());
        }
    }

    private function courierStatusLooksSettled(?string $status): bool
    {
        return $status && (bool) preg_match('/delivered|settled|complete/i', $status);
    }

    private function lostResponse()
    {
        return response()->json([
            'message' => 'Lost / damaged parcels are managed through Stock Incidents on the web admin.',
        ], 422);
    }

    private function orderLabel(Order $order): string
    {
        return '#' . ($order->order_number ?? $order->id);
    }

    /** @return array<int, string> */
    private function missingOrderNotes(array $requestedIds, $orders): array
    {
        $missing = count($requestedIds) - $orders->count();

        return $missing > 0 ? ["{$missing} order(s) not found"] : [];
    }

    private function bulkResponse(int $done, array $skipped)
    {
        return response()->json([
            'message' => $done . ' order(s) processed' . (count($skipped) ? ', ' . count($skipped) . ' skipped' : '') . '.',
            'data'    => [
                'done'    => $done,
                'skipped' => array_values($skipped),
            ],
        ]);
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
