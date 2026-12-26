<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\CourierService;
use App\Services\DuplicateOrderFinder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Mirrors the matching parts of App\Livewire\Admin\OrderShow. */
class OrderExtrasController extends Controller
{
    private const CARRYBEE_CANCELLABLE_STATUSES = ['processing', 'shipped', 'assigned_for_delivery'];

    private const CARRYBEE_FINAL_COURIER_STATUSES = [
        'delivered', 'partial-delivery', 'returned', 'returned-at-sorting',
        'returned-in-transit', 'returned-to-merchant', 'paid-return', 'exchange', 'paid',
    ];

    public function show(Request $request, Order $order)
    {
        $user = $request->user();

        $summary = fn (Order $o, ?string $reason = null) => [
            'id'           => $o->id,
            'order_number' => $o->order_number ?? str_pad($o->id, 6, '0', STR_PAD_LEFT),
            'status_label' => $o->status_label,
            'total'        => (float) $o->total,
            'created_at'   => $o->created_at->toIso8601String(),
            'reason'       => $reason,
        ];

        $canOverride = (bool) ($order->confirmed_at && $user->is_admin);

        $previous = $order->customer_phone
            ? Order::where('customer_phone', $order->customer_phone)
                ->where('id', '!=', $order->id)
                ->latest()
                ->limit(10)
                ->get()
            : collect();

        return response()->json(['data' => [
            'duplicates' => app(DuplicateOrderFinder::class)->forOrder($order)
                ->map(fn ($d) => $summary($d, $d->dup_reason))
                ->values(),
            'duplicate_window_days' => DuplicateOrderFinder::WINDOW_DAYS,
            'previous_orders'       => $previous->map(fn ($o) => $summary($o))->values(),
            'confirmation' => $order->confirmed_at ? [
                'name'         => $order->confirmedBy?->name ?? 'Unknown',
                'at'           => $order->confirmed_at->toIso8601String(),
                'can_override' => $canOverride,
                'staff'        => $canOverride
                    ? $this->staffQuery()->where('id', '!=', (int) $order->confirmed_by)
                        ->orderBy('name')->get(['id', 'name'])
                    : [],
            ] : null,
            'can_link_steadfast'  => $user->can('orders.edit') && ! $order->courier && ! $order->isDirectDelivery(),
            'can_cancel_carrybee' => $user->can('orders.edit') && $this->canCancelCarrybee($order),
        ]]);
    }

    public function linkSteadfast(Request $request, Order $order)
    {
        $validated = $request->validate([
            'consignment_id' => ['required', 'regex:/^\d{1,20}$/'],
            'tracking_code'  => 'nullable|string|max:100',
        ], [
            'consignment_id.regex' => 'Enter the Steadfast consignment ID (digits only).',
        ]);

        $consignmentId = $validated['consignment_id'];
        $trackingCode  = trim((string) ($validated['tracking_code'] ?? ''));

        try {
            DB::transaction(function () use ($request, $order, $consignmentId, $trackingCode) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);

                if ($locked->courier) {
                    throw new \DomainException('This order is already booked with ' . ucfirst($locked->courier) . '.');
                }

                if ($locked->isDirectDelivery()) {
                    throw new \DomainException('This order is set to Direct Delivery. Undo it first.');
                }

                $takenBy = Order::where('consignment_id', $consignmentId)
                    ->where('id', '!=', $locked->id)
                    ->value('order_number');

                if ($takenBy) {
                    throw new \DomainException("Consignment {$consignmentId} is already linked to order #{$takenBy}.");
                }

                $locked->update([
                    'courier'         => 'steadfast',
                    'consignment_id'  => $consignmentId,
                    'tracking_number' => $trackingCode !== '' ? $trackingCode : $locked->tracking_number,
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $locked->id,
                    'status'     => $locked->status,
                    'note'       => "Linked to Steadfast consignment {$consignmentId} (booked outside the system) by "
                        . ($request->user()->name ?? 'admin'),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Steadfast parcel linked. Use Sync Status to pull its current status.']);
    }

    public function cancelCarrybee(Request $request, Order $order)
    {
        $validated = $request->validate(['reason' => 'nullable|string|max:200']);
        $reason    = trim((string) ($validated['reason'] ?? '')) ?: 'Cancelled by merchant';

        if (! $this->canCancelCarrybee($order)) {
            return response()->json(['message' => 'This parcel can no longer be cancelled.'], 422);
        }

        $consignmentId = (string) $order->consignment_id;

        try {
            app(CourierService::class)->carrybee()->cancelOrder($consignmentId, $reason);
        } catch (\Throwable $e) {
            Log::warning('Carrybee cancel failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Carrybee did not cancel the parcel: ' . $e->getMessage()], 422);
        }

        DB::transaction(function () use ($order, $consignmentId, $reason) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            // Booking changed while we were talking to Carrybee: leave it alone.
            if ((string) $locked->consignment_id !== $consignmentId) {
                return;
            }

            $locked->update([
                'courier'                  => null,
                'consignment_id'           => null,
                'tracking_number'          => null,
                'tracking_url'             => null,
                'courier_status'           => null,
                'courier_delivery_fee'     => null,
                'courier_cod_fee'          => null,
                'courier_collected_amount' => null,
                'courier_payout_status'    => null,
                'courier_invoice_id'       => null,
                'courier_paid_at'          => null,
                'status'                   => 'pending',
            ]);

            OrderStatusHistory::create([
                'order_id'   => $locked->id,
                'status'     => 'pending',
                'note'       => "Carrybee parcel {$consignmentId} cancelled via mobile app: {$reason}",
                'created_at' => now(),
            ]);
        });

        return response()->json(['message' => 'Carrybee parcel cancelled. The order is back to Pending.']);
    }

    public function overrideConfirmation(Request $request, Order $order)
    {
        abort_unless((bool) $request->user()->is_admin, 403);

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'reason'  => 'nullable|string|max:200',
        ]);

        $newId  = (int) $validated['user_id'];
        $reason = trim((string) ($validated['reason'] ?? ''));

        try {
            DB::transaction(function () use ($request, $order, $newId, $reason) {
                $locked = Order::with('confirmedBy:id,name')->lockForUpdate()->findOrFail($order->id);

                if (! $locked->confirmed_at) {
                    throw new \DomainException('This order has no confirmation to override.');
                }

                if ((int) $locked->confirmed_by === $newId) {
                    throw new \DomainException('This order is already confirmed by that person.');
                }

                $newUser = $this->staffQuery()->whereKey($newId)->first();

                if (! $newUser) {
                    throw new \DomainException('Please choose a staff member.');
                }

                $oldName = $locked->confirmedBy?->name ?? 'Unknown';

                $locked->update(['confirmed_by' => $newUser->id]);

                $line = '🔁 Confirmation changed by ' . ($request->user()->name ?? 'Admin')
                    . ": {$oldName} → {$newUser->name}" . ($reason !== '' ? ". Reason: {$reason}" : '');

                OrderNote::create([
                    'order_id' => $locked->id,
                    'user_id'  => $request->user()->id,
                    'body'     => Str::limit($line, 2000, '…'),
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $locked->id,
                    'status'     => $locked->status,
                    'note'       => Str::limit($line, 250, '…'),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Confirmed-by updated and a note was added.']);
    }

    /** Mirrors Orders::reorderFrom(): pre-fill only, nothing is saved. */
    public function reorder(Order $order)
    {
        $order->load('items');

        $products = \App\Models\Product::whereIn('id', $order->items->pluck('product_id')->filter())
            ->get()
            ->keyBy('id');

        $items   = [];
        $skipped = [];

        foreach ($order->items as $item) {
            $product = $item->product_id ? $products->get($item->product_id) : null;

            if ($item->product_id && (! $product || ! $product->is_active)) {
                $skipped[] = $item->product_name;
                continue;
            }

            $items[] = [
                'product_id' => $item->product_id,
                'name'       => $item->product_name,
                'variant'    => $item->variant_name,
                'price'      => ($product && ! $item->variant_name) ? (float) $product->effective_price : (float) $item->unit_price,
                'quantity'   => min(100, max(1, (int) $item->quantity)),
            ];
        }

        if ($items === []) {
            return response()->json([
                'message' => 'None of the products in this order are available any more, so it cannot be duplicated.',
            ], 422);
        }

        return response()->json(['data' => [
            'name'           => $order->customer_name,
            'phone'          => $order->customer_phone,
            'email'          => $order->customer_email,
            'address'        => $order->shipping_address,
            'city'           => $order->city,
            'postal'         => $order->postal_code,
            'notes'          => 'Reorder of #' . ($order->order_number ?? $order->id),
            'zone_id'        => $order->shipping_zone_id,
            'shipping_cost'  => (float) $order->shipping_cost,
            'payment_method' => $order->payment_method,
            'items'          => $items,
            'skipped'        => $skipped,
        ]]);
    }

    private function staffQuery()
    {
        return User::query()->where(fn ($q) => $q
            ->where('is_admin', true)
            ->orWhereHas('roles')
            ->orWhereHas('permissions'));
    }

    private function canCancelCarrybee(Order $order): bool
    {
        return $order->courier === 'carrybee'
            && ! empty($order->consignment_id)
            && in_array($order->status, self::CARRYBEE_CANCELLABLE_STATUSES, true)
            && ! in_array((string) $order->courier_status, self::CARRYBEE_FINAL_COURIER_STATUSES, true);
    }
}
