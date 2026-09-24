<?php

namespace App\Services\Finance;

use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\OrderFinance;
use App\Models\Finance\OrderFinanceItem;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\ProductInventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Captures what an order costs when the parcel leaves, and tracks every unit until it is
 * delivered, restocked or written off. Profit (revenue and cost of goods) is posted later,
 * when the courier settles.
 */
class OrderCostingService
{
    /** Order statuses that mean the goods have left the warehouse. */
    public const DISPATCH_STATUSES = ['processing', 'shipped', 'delivered'];

    /** Order statuses that mean dispatched goods are not going to be delivered. */
    protected const RETURN_STATUSES = ['cancelled', 'pending', 'returned'];

    public function __construct(
        protected InventoryService $inventory,
        protected LedgerService $ledger
    ) {
    }

    /**
     * Called by the Order observer. Must NEVER throw: a finance problem may not
     * break an order status change or a courier webhook.
     */
    public function handleStatusChange(Order $order): void
    {
        try {
            if (in_array($order->status, self::DISPATCH_STATUSES, true)) {
                $finance = $this->dispatch($order);

                if ($finance->attention_note) {
                    $finance->update(['attention_note' => null]);
                }

                $this->refreshStatus($finance);

                return;
            }

            $finance = OrderFinance::where('order_id', $order->id)->first();

            if (! $finance || $finance->items()->doesntExist()) {
                return;
            }

            if ($order->status === 'cancelled' && $finance->settled_at && $finance->items()->where('qty_delivered', '>', 0)->exists()) {
                $finance->update(['attention_note' => 'Cancelled after the courier settlement. If money was refunded to the customer, post it in the Ledger and restock the goods.']);
            } elseif ($order->status === 'pending') {
                $finance->update(['attention_note' => 'Moved back to Pending after it was dispatched. If the parcel did not leave, restock it from Returns.']);
            }

            $this->refreshStatus($finance);
        } catch (Throwable $e) {
            Log::error('Finance order costing failed', ['order_id' => $order->id, 'error' => $e->getMessage()]);
            $this->recordFailure($order->id, $e);
        }
    }

    /**
     * Take the goods out of inventory and remember the cost. Idempotent.
     *
     * @param bool $deductStock false = legacy order shipped before finance tracking existed:
     *                          cost is estimated and stock is NOT touched.
     */
    public function dispatch(Order $order, bool $deductStock = true): OrderFinance
    {
        return DB::transaction(function () use ($order, $deductStock) {
            DB::table('order_finance')->insertOrIgnore([
                'order_id'   => $order->id,
                'status'     => OrderFinance::STATUS_DISPATCHED,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $finance = OrderFinance::where('order_id', $order->id)->lockForUpdate()->firstOrFail();

            if ($finance->items()->exists()) {
                return $finance;
            }

            $order->loadMissing('items');

            if ($order->items->isEmpty()) {
                throw new DomainException('The order has no items to cost.');
            }

            $costMissing = false;

            foreach ($order->items as $orderItem) {
                $parts = $this->partsFor($orderItem);

                $unitCostPerSold = 0.0;
                $componentRows   = [];

                if (empty($parts)) {
                    $costMissing = true; // product deleted or unknown
                }

                foreach ($parts as $part) {
                    $units = (int) $orderItem->quantity * $part['qty'];

                    if ($deductStock) {
                        $movement = $this->inventory->record([
                            'product_id'     => $part['product_id'],
                            'type'           => 'sale',
                            'quantity'       => -$units,
                            'movement_date'  => now(),
                            'reference_type' => 'order',
                            'reference_id'   => $order->id,
                            'source_key'     => "dispatch:{$orderItem->id}:{$part['product_id']}",
                            'notes'          => "Order {$order->order_number}",
                        ]);

                        $cost        = (float) $movement->unit_cost;
                        $costMissing = $costMissing || (bool) $movement->cost_missing;
                    } else {
                        $inventory   = ProductInventory::where('product_id', $part['product_id'])->first();
                        $cost        = $inventory ? $inventory->effectiveCost() : 0.0;
                        $costMissing = $costMissing || $cost <= 0;
                    }

                    $unitCostPerSold += $cost * $part['qty'];

                    $componentRows[] = [
                        'stock_product_id' => $part['product_id'],
                        'qty_per_unit'     => $part['qty'],
                        'unit_cost'        => $cost,
                    ];
                }

                $item = $finance->items()->create([
                    'order_id'      => $order->id,
                    'order_item_id' => $orderItem->id,
                    'product_id'    => $orderItem->product_id,
                    'product_name'  => $orderItem->product_name,
                    'qty'           => (int) $orderItem->quantity,
                    'unit_price'    => (float) $orderItem->unit_price,
                    'unit_cost'     => round($unitCostPerSold, 4),
                ]);

                foreach ($componentRows as $row) {
                    $item->components()->create($row);
                }
            }

            $finance->update([
                'status'        => OrderFinance::STATUS_DISPATCHED,
                'is_legacy'     => ! $deductStock,
                'cost_missing'  => $costMissing,
                'dispatched_at' => $finance->dispatched_at ?? now(),
                'error_message' => null,
            ]);

            return $finance->refresh();
        });
    }

    /** Re-derive the state of an order's goods from its unit counters. */
    public function refreshStatus(OrderFinance $finance): OrderFinance
    {
        $finance->load('items');

        if ($finance->items->isEmpty()) {
            return $finance;
        }

        $unaccounted   = $finance->items->sum(fn ($item) => $item->pendingUnits());
        $hasSettlement = CourierSettlementLine::where('order_id', $finance->order_id)->where('status', 'posted')->exists();
        $orderStatus   = Order::whereKey($finance->order_id)->value('status');

        if ($unaccounted <= 0) {
            $status = OrderFinance::STATUS_COMPLETED;
        } elseif (in_array($orderStatus, self::RETURN_STATUSES, true) || $hasSettlement) {
            $status = OrderFinance::STATUS_RETURN_PENDING;
        } else {
            $status = OrderFinance::STATUS_DISPATCHED;
        }

        $finance->update([
            'status'       => $status,
            'settled_at'   => $hasSettlement ? ($finance->settled_at ?? now()) : null,
            'completed_at' => $status === OrderFinance::STATUS_COMPLETED ? ($finance->completed_at ?? now()) : null,
        ]);

        return $finance;
    }

    /**
     * Make sure an order has cost records before it is settled.
     * No record at all = shipped before tracking started (legacy: no stock movement).
     * A record with no items = a failed dispatch: try again and deduct stock.
     */
    public function ensureForSettlement(Order $order): OrderFinance
    {
        $finance = OrderFinance::where('order_id', $order->id)->first();

        if ($finance && $finance->items()->exists()) {
            return $finance;
        }

        return $this->dispatch($order, deductStock: $finance !== null);
    }

    /** Retry a failed dispatch. */
    public function retry(OrderFinance $finance): OrderFinance
    {
        $order = Order::with('items')->find($finance->order_id);

        if (! $order) {
            throw new DomainException('The order no longer exists.');
        }

        if (! in_array($order->status, self::DISPATCH_STATUSES, true)) {
            throw new DomainException("The order is {$order->status}, so there is nothing to dispatch yet.");
        }

        return $this->refreshStatus($this->dispatch($order));
    }

    /**
     * Decide what happened to units that came back.
     *
     * @param array<int, array{restock?:int|string, damaged?:int|string}> $decisions keyed by order_finance_items.id
     */
    public function processReturn(OrderFinance $finance, array $decisions, ?User $by = null): OrderFinance
    {
        return DB::transaction(function () use ($finance, $decisions, $by) {
            $finance = OrderFinance::whereKey($finance->id)->lockForUpdate()->firstOrFail();

            if ($finance->status !== OrderFinance::STATUS_RETURN_PENDING) {
                throw new DomainException('This order has no returns waiting for a decision.');
            }

            $items = $finance->items()->with('components')->lockForUpdate()->get()->keyBy('id');
            $token = (string) Str::uuid();
            $any   = false;

            foreach ($decisions as $itemId => $decision) {
                $item = $items->get((int) $itemId);

                if (! $item) {
                    throw new DomainException('An item in this return no longer exists.');
                }

                $restock = max(0, (int) ($decision['restock'] ?? 0));
                $damaged = max(0, (int) ($decision['damaged'] ?? 0));

                if ($restock + $damaged === 0) {
                    continue;
                }

                if ($restock + $damaged > $item->pendingUnits()) {
                    throw new DomainException("More units than are waiting for a decision for \"{$item->product_name}\".");
                }

                if ($restock > 0) {
                    foreach ($item->components as $component) {
                        $unitCost = (float) $component->unit_cost;

                        if ($unitCost <= 0) {
                            $unitCost = (float) (ProductInventory::where('product_id', $component->stock_product_id)->first()?->effectiveCost() ?? 0);
                        }

                        $this->inventory->record([
                            'product_id'     => $component->stock_product_id,
                            'type'           => 'return_restock',
                            'quantity'       => $restock * $component->qty_per_unit,
                            'unit_cost'      => $unitCost,
                            'movement_date'  => now(),
                            'reference_type' => 'order',
                            'reference_id'   => $finance->order_id,
                            'source_key'     => "return_restock:{$token}:{$item->id}:{$component->id}",
                            'notes'          => "Returned to stock: {$item->product_name}",
                            'created_by'     => $by?->id,
                        ]);
                    }
                }

                if ($damaged > 0) {
                    $loss = round($damaged * (float) $item->unit_cost, 2);

                    if ($loss >= 0.005) {
                        $this->ledger->post([
                            'entry_type'          => 'expense',
                            'direction'           => LedgerEntry::OUT,
                            'amount'              => $loss,
                            'entry_date'          => now(),
                            'expense_category_id' => ExpenseCategory::where('slug', config('finance.inventory.write_off_category_slug'))->value('id'),
                            'expense_type'        => 'direct',
                            'product_id'          => $item->product_id,
                            'reference_type'      => 'order_return',
                            'reference_id'        => $finance->order_id,
                            'source_key'          => "return_damaged:{$token}:{$item->id}",
                            'description'         => "Damaged return ({$damaged} × {$item->product_name})",
                            'created_by'          => $by?->id,
                        ]);
                    }
                }

                $item->update([
                    'qty_restocked' => $item->qty_restocked + $restock,
                    'qty_damaged'   => $item->qty_damaged + $damaged,
                ]);

                $any = true;
            }

            if (! $any) {
                throw new DomainException('Enter a quantity to restock or mark as damaged.');
            }

            $this->refreshStatus($finance);

            activity('finance')
                ->performedOn($finance)
                ->causedBy($by ?? auth()->user())
                ->withProperties(['decisions' => $decisions])
                ->log('return_processed');

            return $finance;
        });
    }

    // ── Internals ─────────────────────────────────────────────

    /** The stocked products behind an order line (a bundle expands into its components). */
    protected function partsFor(OrderItem $item): array
    {
        if (! $item->product_id || ! Product::whereKey($item->product_id)->exists()) {
            return [];
        }

        $bundle = ProductBundleItem::where('bundle_product_id', $item->product_id)->get();

        if ($bundle->isEmpty()) {
            return [['product_id' => (int) $item->product_id, 'qty' => 1]];
        }

        return $bundle
            ->map(fn ($b) => ['product_id' => (int) $b->component_product_id, 'qty' => (int) $b->quantity])
            ->all();
    }

    protected function recordFailure(int $orderId, Throwable $e): void
    {
        try {
            $message = Str::limit($e->getMessage(), 480, '');

            if (OrderFinanceItem::where('order_id', $orderId)->exists()) {
                OrderFinance::where('order_id', $orderId)->update(['attention_note' => 'Finance sync problem: ' . $message]);

                return;
            }

            DB::table('order_finance')->updateOrInsert(
                ['order_id' => $orderId],
                ['status' => OrderFinance::STATUS_ERROR, 'error_message' => $message, 'updated_at' => now(), 'created_at' => now()]
            );
        } catch (Throwable $inner) {
            Log::error('Could not record finance failure', ['order_id' => $orderId, 'error' => $inner->getMessage()]);
        }
    }
}
