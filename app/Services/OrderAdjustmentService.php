<?php

namespace App\Services;

use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\OrderFinance;
use App\Models\Finance\OrderFinanceItem;
use App\Models\Finance\ProductInventory;
use App\Models\Order;
use App\Models\OrderAdjustment;
use App\Models\OrderAdjustmentItem;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\Finance\InventoryService;
use App\Services\Finance\LedgerService;
use App\Services\Finance\OrderCostingService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Partial delivery, damage and after-booking discounts.
 *
 * Money not yet collected : the order total is reduced.
 * Money already collected : the total stays, a refund becomes due, and the ledger
 *                           entry is posted when the refund is actually paid.
 */
class OrderAdjustmentService
{
    /** Statuses in which a dispatched order can be adjusted. */
    public const ADJUSTABLE_STATUSES = ['processing', 'shipped', 'assigned_for_delivery', 'returning', 'delivered'];

    public function __construct(
        protected InventoryService $inventory,
        protected LedgerService $ledger,
        protected OrderCostingService $costing
    ) {
    }

    public function mayRequest(?User $user): bool
    {
        return $user !== null && ($user->is_admin || $user->can('orders.adjust'));
    }

    public function mayApprove(?User $user): bool
    {
        return (bool) $user?->is_admin;
    }

    public function canAdjust(Order $order): bool
    {
        return in_array($order->status, self::ADJUSTABLE_STATUSES, true)
            && ($order->courier || $order->isDirectDelivery());
    }

    /** True when the money is certainly with us, so only a refund is possible. */
    public function mustRefund(Order $order): bool
    {
        return $order->payment_status === 'paid' || $this->settlementLine($order->id) !== null;
    }

    /**
     * @param array{type:string, note:string, amount?:mixed, lines?:array<int, array<string, mixed>>} $data
     *        lines are keyed by order_items.id
     */
    public function request(Order $order, array $data, User $by, bool $collected = false): OrderAdjustment
    {
        if (! $this->mayRequest($by)) {
            throw new DomainException('You are not allowed to adjust orders.');
        }

        $type = (string) ($data['type'] ?? '');
        $note = trim((string) ($data['note'] ?? ''));

        if (! array_key_exists($type, OrderAdjustment::TYPES)) {
            throw new DomainException('Choose an adjustment type.');
        }

        if (mb_strlen($note) < 3 || mb_strlen($note) > 500) {
            throw new DomainException('Write a note between 3 and 500 characters.');
        }

        $adjustment = DB::transaction(function () use ($order, $data, $type, $note, $by, $collected) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($order->id);

            if (! $this->canAdjust($order)) {
                throw new DomainException('Only dispatched orders (courier or direct delivery) can be adjusted.');
            }

            if (OrderAdjustment::where('order_id', $order->id)->pending()->exists()) {
                throw new DomainException('This order already has an adjustment waiting for approval.');
            }

            $lines  = $type === 'discount' ? [] : $this->buildLines($order, (array) ($data['lines'] ?? []));
            $amount = $type === 'discount'
                ? round((float) ($data['amount'] ?? 0), 2)
                : round(array_sum(array_column($lines, 'amount')), 2);

            $this->assertAmount($order, $amount);

            $adjustment = OrderAdjustment::create([
                'order_id'     => $order->id,
                'type'         => $type,
                'status'       => OrderAdjustment::STATUS_PENDING,
                'amount'       => $amount,
                'note'         => $note,
                'requested_by' => $by->id,
            ]);

            foreach ($lines as $line) {
                $adjustment->items()->create($line);
            }

            $this->history($order, "Adjustment requested by {$by->name}: {$adjustment->type_label} ৳" . number_format($amount, 2));

            // A super admin's own request needs no second person.
            return $this->mayApprove($by)
                ? $this->approve($adjustment, $by, $collected)
                : $adjustment;
        });

        if ($adjustment->isPending()) {
            $this->note(
                $adjustment,
                $by,
                "⏳ {$adjustment->type_label} of ৳" . number_format((float) $adjustment->amount, 2) . " needs super admin approval.\n{$note}",
                notify: true
            );
        }

        return $adjustment;
    }

    /** @param bool $collected the full amount was already taken from the customer */
    public function approve(OrderAdjustment $adjustment, User $by, bool $collected = false): OrderAdjustment
    {
        if (! $this->mayApprove($by)) {
            throw new DomainException('Only a super admin can approve adjustments.');
        }

        $approved = DB::transaction(function () use ($adjustment, $by, $collected) {
            $order      = Order::with('items')->lockForUpdate()->findOrFail($adjustment->order_id);
            $adjustment = OrderAdjustment::with('items')->lockForUpdate()->findOrFail($adjustment->id);

            if (! $adjustment->isPending()) {
                throw new DomainException('This adjustment has already been reviewed.');
            }

            if (! $this->canAdjust($order)) {
                throw new DomainException("The order is now {$order->status}, so it cannot be adjusted.");
            }

            $amount = (float) $adjustment->amount;
            $this->assertAmount($order, $amount);

            $refund   = $collected || $this->mustRefund($order);
            $oldTotal = (float) $order->total;
            $newTotal = $refund ? $oldTotal : round($oldTotal - $amount, 2);

            $this->applyStock($order, $adjustment, $by);

            if (! $refund) {
                $order->update(['total' => $newTotal]);
            }

            $adjustment->update([
                'status'        => OrderAdjustment::STATUS_APPROVED,
                'old_total'     => $oldTotal,
                'new_total'     => $newTotal,
                'reviewed_by'   => $by->id,
                'reviewed_at'   => now(),
                'refund_amount' => $refund ? $amount : 0,
                'refund_status' => $refund ? OrderAdjustment::REFUND_DUE : OrderAdjustment::REFUND_NONE,
            ]);

            $this->history($order, "Adjustment approved by {$by->name}: " . ($refund
                ? 'refund due ৳' . number_format($amount, 2)
                : 'total ৳' . number_format($oldTotal, 2) . ' → ৳' . number_format($newTotal, 2)));

            return $adjustment;
        });

        $message = $approved->refund_status === OrderAdjustment::REFUND_DUE
            ? 'Refund due: ৳' . number_format((float) $approved->refund_amount, 2)
            : 'New total: ৳' . number_format((float) $approved->new_total, 2)
                . ($approved->order->courier ? '. Update the COD amount with the courier.' : '');

        $this->note($approved, $by, "✅ {$approved->type_label} approved. {$message}\n{$approved->note}");

        return $approved;
    }

    public function reject(OrderAdjustment $adjustment, User $by, string $reason): void
    {
        if (! $this->mayApprove($by)) {
            throw new DomainException('Only a super admin can reject adjustments.');
        }

        $reason = $this->cleanReason($reason);

        DB::transaction(function () use ($adjustment, $by, $reason) {
            $adjustment = OrderAdjustment::lockForUpdate()->findOrFail($adjustment->id);

            if (! $adjustment->isPending()) {
                throw new DomainException('This adjustment has already been reviewed.');
            }

            $adjustment->update([
                'status'        => OrderAdjustment::STATUS_REJECTED,
                'reviewed_by'   => $by->id,
                'reviewed_at'   => now(),
                'reject_reason' => $reason,
            ]);

            $this->history($adjustment->order, "Adjustment rejected by {$by->name}: {$reason}");
        });

        $this->note($adjustment, $by, "❌ {$adjustment->type_label} rejected: {$reason}");
    }

    public function reverse(OrderAdjustment $adjustment, User $by, string $reason): void
    {
        if (! $this->mayApprove($by)) {
            throw new DomainException('Only a super admin can reverse adjustments.');
        }

        $reason = $this->cleanReason($reason);

        DB::transaction(function () use ($adjustment, $by, $reason) {
            $order      = Order::lockForUpdate()->findOrFail($adjustment->order_id);
            $adjustment = OrderAdjustment::with('items')->lockForUpdate()->findOrFail($adjustment->id);

            if ($adjustment->status !== OrderAdjustment::STATUS_APPROVED) {
                throw new DomainException('Only an approved adjustment can be reversed.');
            }

            if ($adjustment->refund_status === OrderAdjustment::REFUND_PAID) {
                throw new DomainException('The refund is already paid. Correct it with a Ledger entry.');
            }

            $line = $this->settlementLine($order->id);

            if ($line && $line->created_at->gt($adjustment->reviewed_at)) {
                throw new DomainException('This order was settled after the adjustment. Reverse the courier settlement first.');
            }

            $this->undoStock($adjustment, settled: $line !== null, by: $by);

            $entries = LedgerEntry::query()
                ->where('reference_type', 'order_adjustment')
                ->where('reference_id', $adjustment->id)
                ->whereNull('reverses_entry_id')
                ->whereDoesntHave('reversedBy')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason);
            }

            // Only adjustments that reduced the total give it back.
            if ($adjustment->refund_status === OrderAdjustment::REFUND_NONE) {
                $order->update(['total' => round((float) $order->total + (float) $adjustment->amount, 2)]);
            }

            $adjustment->update([
                'status'         => OrderAdjustment::STATUS_REVERSED,
                'refund_status'  => OrderAdjustment::REFUND_NONE,
                'refund_amount'  => 0,
                'reversed_by'    => $by->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            $this->history($order, "Adjustment reversed by {$by->name}: {$reason}");
        });

        $this->note($adjustment, $by, "↩️ {$adjustment->type_label} reversed: {$reason}");
    }

    public function markRefunded(OrderAdjustment $adjustment, User $by, int $accountId, string $method, string $reference = ''): void
    {
        if (! $this->mayApprove($by)) {
            throw new DomainException('Only a super admin can record refunds.');
        }

        $method    = trim($method);
        $reference = trim($reference);

        if ($method === '' || mb_strlen($method) > 30 || mb_strlen($reference) > 100) {
            throw new DomainException('Enter the refund method (up to 30 characters) and a shorter reference.');
        }

        if (! FinancialAccount::whereKey($accountId)->where('is_active', true)->exists()) {
            throw new DomainException('Choose the account that paid the refund.');
        }

        DB::transaction(function () use ($adjustment, $by, $accountId, $method, $reference) {
            $adjustment = OrderAdjustment::with('order')->lockForUpdate()->findOrFail($adjustment->id);

            if ($adjustment->refund_status !== OrderAdjustment::REFUND_DUE) {
                throw new DomainException('There is no refund due on this adjustment.');
            }

            $this->ledger->post([
                'entry_type'           => 'refund',
                'direction'            => LedgerEntry::OUT,
                'amount'               => (float) $adjustment->refund_amount,
                'entry_date'           => now(),
                'financial_account_id' => $accountId,
                'reference_type'       => 'order_adjustment',
                'reference_id'         => $adjustment->id,
                'source_key'           => "adjustment:{$adjustment->id}:refund",
                'description'          => "Refund for order {$adjustment->order->order_number} ({$method})",
                'created_by'           => $by->id,
            ]);

            $adjustment->update([
                'refund_status'    => OrderAdjustment::REFUND_PAID,
                'refund_method'    => $method,
                'refund_reference' => $reference ?: null,
                'refunded_by'      => $by->id,
                'refunded_at'      => now(),
            ]);

            $this->history($adjustment->order, "Refund of ৳" . number_format((float) $adjustment->refund_amount, 2) . " paid by {$by->name} ({$method})");
        });
    }

    // ── Internals ─────────────────────────────────────────────

    protected function buildLines(Order $order, array $input): array
    {
        $lines = [];

        foreach ($input as $orderItemId => $row) {
            $quantity = (int) ($row['quantity'] ?? 0);

            if ($quantity <= 0) {
                continue;
            }

            $item = $order->items->firstWhere('id', (int) $orderItemId);

            if (! $item) {
                throw new DomainException('An item no longer belongs to this order.');
            }

            if ($quantity > (int) $item->quantity) {
                throw new DomainException("\"{$item->product_name}\": only {$item->quantity} unit(s) were ordered.");
            }

            $amount = round((float) ($row['amount'] ?? 0), 2);

            if ($amount < 0 || $amount > round($quantity * (float) $item->unit_price, 2)) {
                throw new DomainException("\"{$item->product_name}\": the amount cannot be more than the price of those units.");
            }

            $action = (string) ($row['stock_action'] ?? OrderAdjustmentItem::STOCK_NONE);

            if (! array_key_exists($action, OrderAdjustmentItem::STOCK_ACTIONS)) {
                throw new DomainException('Choose what happens to the stock.');
            }

            $lines[] = [
                'order_item_id' => $item->id,
                'product_name'  => Str::limit($item->product_name . ($item->variant_name ? " ({$item->variant_name})" : ''), 250),
                'quantity'      => $quantity,
                'amount'        => $amount,
                'stock_action'  => $action,
            ];
        }

        if (empty($lines)) {
            throw new DomainException('Enter a quantity for at least one item.');
        }

        return $lines;
    }

    protected function assertAmount(Order $order, float $amount): void
    {
        $refunded  = (float) OrderAdjustment::where('order_id', $order->id)->approved()->sum('refund_amount');
        $available = round((float) $order->total - $refunded, 2);

        if ($amount <= 0 || $amount >= $available) {
            throw new DomainException('The amount must be more than 0 and less than ৳' . number_format($available, 2) . '. For a full return, use the Returned status.');
        }
    }

    protected function applyStock(Order $order, OrderAdjustment $adjustment, User $by): void
    {
        $moving = $adjustment->items->where('stock_action', '!=', OrderAdjustmentItem::STOCK_NONE);

        if ($moving->isEmpty()) {
            return;
        }

        $settled = $this->settlementLine($order->id) !== null;
        $finance = $this->costing->ensureForSettlement($order);
        $finance = OrderFinance::whereKey($finance->id)->lockForUpdate()->firstOrFail();
        $items   = $finance->items()->with('components')->lockForUpdate()->get()->keyBy('order_item_id');

        foreach ($moving as $row) {
            $item = $items->get($row->order_item_id);

            if (! $item) {
                throw new DomainException("No cost record for \"{$row->product_name}\".");
            }

            $free = $settled ? (int) $item->qty_delivered : $item->pendingUnits();

            if ($row->quantity > $free) {
                throw new DomainException("Only {$free} unit(s) of \"{$row->product_name}\" can still be moved.");
            }

            $cost = round($row->quantity * (float) $item->unit_cost, 2);

            // Settlement already booked these units as sold, so take that cost back.
            if ($settled) {
                $this->postEntry($adjustment, $item, 'cogs', LedgerEntry::IN, $cost, "cogs:{$row->id}", "Cost returned: {$row->quantity} × {$item->product_name}", $by);
                $item->qty_delivered -= $row->quantity;
            }

            if ($row->stock_action === OrderAdjustmentItem::STOCK_RESTOCK) {
                foreach ($this->parts($item) as $part) {
                    $this->inventory->record([
                        'product_id'     => $part['product_id'],
                        'type'           => 'return_restock',
                        'quantity'       => $row->quantity * $part['qty'],
                        'unit_cost'      => $part['cost'],
                        'movement_date'  => now(),
                        'reference_type' => 'order',
                        'reference_id'   => $order->id,
                        'source_key'     => "adjustment:{$adjustment->id}:{$row->id}:{$part['product_id']}",
                        'notes'          => "Order {$order->order_number} adjustment: {$item->product_name}",
                        'created_by'     => $by->id,
                    ]);
                }

                $item->qty_restocked += $row->quantity;
            } else {
                $this->postEntry($adjustment, $item, 'expense', LedgerEntry::OUT, $cost, "damaged:{$row->id}", "Damaged: {$row->quantity} × {$item->product_name}", $by);
                $item->qty_damaged += $row->quantity;
            }

            $item->save();
        }

        // Before settlement at least one unit must remain, or the parcel could never be settled.
        if (! $settled && $items->sum(fn ($item) => $item->pendingUnits()) < 1) {
            throw new DomainException('This would remove every unit. Mark the order Returned instead.');
        }

        $this->costing->refreshStatus($finance);
    }

    protected function undoStock(OrderAdjustment $adjustment, bool $settled, User $by): void
    {
        $moving = $adjustment->items->where('stock_action', '!=', OrderAdjustmentItem::STOCK_NONE);

        if ($moving->isEmpty()) {
            return;
        }

        $finance = OrderFinance::where('order_id', $adjustment->order_id)->lockForUpdate()->firstOrFail();
        $items   = $finance->items()->with('components')->lockForUpdate()->get()->keyBy('order_item_id');

        foreach ($moving as $row) {
            $item    = $items->get($row->order_item_id);
            $counter = $row->stock_action === OrderAdjustmentItem::STOCK_RESTOCK ? 'qty_restocked' : 'qty_damaged';

            if (! $item || $item->{$counter} < $row->quantity) {
                throw new DomainException("The stock records for \"{$row->product_name}\" have changed, so this cannot be reversed.");
            }

            if ($row->stock_action === OrderAdjustmentItem::STOCK_RESTOCK) {
                foreach ($this->parts($item) as $part) {
                    $this->inventory->record([
                        'product_id'     => $part['product_id'],
                        'type'           => 'adjustment',
                        'quantity'       => -($row->quantity * $part['qty']),
                        'unit_cost'      => $part['cost'],
                        'movement_date'  => now(),
                        'reference_type' => 'order_adjustment',
                        'reference_id'   => $adjustment->id,
                        'source_key'     => "adjustment_reversal:{$adjustment->id}:{$row->id}:{$part['product_id']}",
                        'notes'          => "Adjustment reversed: {$item->product_name}",
                        'created_by'     => $by->id,
                    ]);
                }
            }

            $item->{$counter} -= $row->quantity;

            if ($settled) {
                $item->qty_delivered += $row->quantity;
            }

            $item->save();
        }

        $this->costing->refreshStatus($finance);
    }

    /** Stocked products behind a finance line (bundles have components). */
    protected function parts(OrderFinanceItem $item): array
    {
        $parts = $item->components->isNotEmpty()
            ? $item->components->map(fn ($c) => ['product_id' => (int) $c->stock_product_id, 'qty' => (int) $c->qty_per_unit, 'cost' => (float) $c->unit_cost])->all()
            : [['product_id' => (int) $item->product_id, 'qty' => 1, 'cost' => (float) $item->unit_cost]];

        foreach ($parts as &$part) {
            if (! $part['product_id']) {
                throw new DomainException("\"{$item->product_name}\" has no product, so it cannot be restocked.");
            }

            if ($part['cost'] <= 0) {
                $part['cost'] = (float) (ProductInventory::where('product_id', $part['product_id'])->first()?->effectiveCost() ?? 0);
            }
        }

        return $parts;
    }

    protected function postEntry(OrderAdjustment $adjustment, OrderFinanceItem $item, string $type, string $direction, float $amount, string $key, string $text, User $by): void
    {
        if ($amount < 0.005) {
            return;
        }

        $this->ledger->post([
            'entry_type'          => $type,
            'direction'           => $direction,
            'amount'              => $amount,
            'entry_date'          => now(),
            'expense_category_id' => $type === 'expense'
                ? ExpenseCategory::where('slug', config('finance.inventory.write_off_category_slug'))->value('id')
                : null,
            'expense_type'        => $type === 'expense' ? 'direct' : null,
            'product_id'          => $item->product_id,
            'reference_type'      => 'order_adjustment',
            'reference_id'        => $adjustment->id,
            'source_key'          => "adjustment:{$adjustment->id}:{$key}",
            'description'         => $text,
            'created_by'          => $by->id,
        ]);
    }

    protected function settlementLine(int $orderId): ?CourierSettlementLine
    {
        return CourierSettlementLine::where('order_id', $orderId)->where('status', 'posted')->latest('id')->first();
    }

    protected function cleanReason(string $reason): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            throw new DomainException('Write a reason between 3 and 255 characters.');
        }

        return $reason;
    }

    protected function history(Order $order, string $text): void
    {
        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $order->status,
            'note'       => Str::limit($text, 250),
            'created_at' => now(),
        ]);
    }

    /** A note or notification problem must never undo a saved adjustment. */
    protected function note(OrderAdjustment $adjustment, User $by, string $body, bool $notify = false): void
    {
        try {
            $note = OrderNote::create([
                'order_id' => $adjustment->order_id,
                'user_id'  => $by->id,
                'body'     => Str::limit($body, 1990),
            ]);

            if ($notify) {
                app(OrderNoteNotificationService::class)->notifyNoteAdded($note);
            }
        } catch (\Throwable $e) {
            Log::warning('Adjustment note failed', ['adjustment' => $adjustment->id, 'error' => $e->getMessage()]);
        }
    }
}
