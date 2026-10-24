<?php

namespace App\Services\Finance;

use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\OrderFinance;
use App\Models\Finance\OrderFinanceItem;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\ProductInventory;
use App\Models\Finance\StockIncident;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lost / damaged / sample stock. Every case is an immutable StockIncident row
 * that is tied to the ledger (expense) and, where goods are still in the
 * warehouse, to an inventory movement.
 *
 *  - order incidents  : units already left inventory at dispatch -> write-off only
 *  - stock incidents  : units are still on the shelf -> stock-out movement + expense
 */
class StockIncidentService
{
    /** Order statuses in which a booked parcel can still be reported lost / damaged. */
    public const REPORTABLE_STATUSES = ['processing', 'shipped', 'assigned_for_delivery', 'returning', 'delivered'];

    public function __construct(
        protected InventoryService $inventory,
        protected LedgerService $ledger,
        protected OrderCostingService $costing
    ) {
    }

    // ── Order-linked incidents (courier lost / damaged) ───────

    /**
     * Units of this order that can still be reported. Creates the finance cost
     * record first if the order has none yet (same behaviour as settlement).
     *
     * @return array<int, array{id:int, name:string, pending:int, qty:string}>
     */
    public function pendingItems(Order $order): array
    {
        $this->assertReportable($order);

        $finance = $this->costing->ensureForSettlement($order);

        $items = $finance->items()->get()
            ->filter(fn (OrderFinanceItem $i) => $i->pendingUnits() > 0)
            ->map(fn (OrderFinanceItem $i) => [
                'id'      => $i->id,
                'name'    => $i->product_name,
                'pending' => $i->pendingUnits(),
                'qty'     => '',
            ])
            ->values()
            ->all();

        if (empty($items)) {
            throw new DomainException("Order {$order->order_number} has no units left to report.");
        }

        return $items;
    }

    /**
     * @param array<int, int|string> $quantities order_finance_items.id => units lost / damaged
     * @return Collection<int, StockIncident>
     */
    public function recordOrderIncident(
        Order $order,
        string $type,
        array $quantities,
        $date,
        ?string $reason,
        ?string $note,
        string $token,
        ?User $by = null
    ): Collection {
        $def = $this->definition($type, 'order');

        if (($existing = $this->existing($token))->isNotEmpty()) {
            return $existing;
        }

        $reason = trim((string) $reason);

        if ($reason === '') {
            throw new DomainException('Enter a reason (for example: "Steadfast confirmed the parcel is lost").');
        }

        $quantities = collect($quantities)->map(fn ($q) => (int) $q)->filter(fn ($q) => $q > 0);

        if ($quantities->isEmpty()) {
            throw new DomainException('Enter how many units were lost or damaged.');
        }

        $date = $this->parseDate($date);

        return DB::transaction(function () use ($order, $type, $def, $quantities, $date, $reason, $note, $token, $by) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $this->assertReportable($order);

            $finance = $this->costing->ensureForSettlement($order);
            $finance = OrderFinance::whereKey($finance->id)->lockForUpdate()->firstOrFail();
            $items   = $finance->items()->with('components')->lockForUpdate()->get()->keyBy('id');

            $rows    = collect();
            $summary = [];

            foreach ($quantities as $itemId => $qty) {
                $item = $items->get((int) $itemId);

                if (! $item) {
                    throw new DomainException('An item in this report no longer exists.');
                }

                if ($qty > $item->pendingUnits()) {
                    throw new DomainException("Only {$item->pendingUnits()} unit(s) of \"{$item->product_name}\" are still unaccounted for.");
                }

                $parts = $item->components->isNotEmpty()
                    ? $item->components->map(fn ($c) => [
                        'product_id' => (int) $c->stock_product_id,
                        'units'      => $qty * (int) $c->qty_per_unit,
                        'cost'       => (float) $c->unit_cost,
                    ])->all()
                    : [['product_id' => (int) $item->product_id, 'units' => $qty, 'cost' => (float) $item->unit_cost]];

                foreach ($parts as $part) {
                    $cost = $part['cost'] > 0
                        ? $part['cost']
                        : (float) (ProductInventory::where('product_id', $part['product_id'])->first()?->effectiveCost() ?? 0);

                    $rows->push($this->createRow([
                        'type'                  => $type,
                        'batch_token'           => $token,
                        'incident_date'         => $date,
                        'product_id'            => $part['product_id'] ?: null,
                        'product_name'          => Product::whereKey($part['product_id'])->value('name') ?? $item->product_name,
                        'quantity'              => $part['units'],
                        'item_qty'              => $qty,
                        'unit_cost'             => $cost,
                        'order_id'              => $order->id,
                        'order_number'          => $order->order_number,
                        'order_finance_item_id' => $item->id,
                        'courier'               => $order->courier,
                        'reason'                => $reason,
                        'note'                  => $note,
                        'created_by'            => $by?->id ?? auth()->id(),
                    ]));
                }

                $item->increment($def['counter'], $qty);
                $summary[] = "{$qty} × {$item->product_name}";
            }

            $finance->load('items');
            $this->costing->refreshStatus($finance);

            $writtenOff = $finance->items->every(fn ($i) => (int) $i->qty_delivered === 0
                && (int) $i->qty_restocked === 0
                && $i->pendingUnits() === 0);

            if ($writtenOff && $order->status !== 'lost') {
                $order->update(['status' => 'lost']);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $order->status,
                'note'       => Str::limit("{$def['label']}: " . implode(', ', $summary) . " — {$reason} ({$rows->first()->number})", 250),
                'created_at' => now(),
            ]);

            activity('finance')
                ->performedOn($order)
                ->causedBy($by ?? auth()->user())
                ->withProperties(['type' => $type, 'items' => $summary, 'token' => $token])
                ->log('stock_incident_recorded');

            return $rows;
        });
    }

    // ── Stock incidents (lost / damaged by us, free samples) ──

    /** @return Collection<int, StockIncident> */
    public function recordStockIncident(
        string $type,
        int $productId,
        int $quantity,
        $date,
        ?string $reason,
        ?string $note,
        ?string $recipient,
        string $token,
        ?User $by = null
    ): Collection {
        $def = $this->definition($type, 'stock');

        if (($existing = $this->existing($token))->isNotEmpty()) {
            return $existing;
        }

        if ($quantity < 1) {
            throw new DomainException('The quantity must be at least 1.');
        }

        $reason    = trim((string) $reason);
        $recipient = trim((string) $recipient);

        if ($type === 'sample') {
            if ($recipient === '') {
                throw new DomainException('Enter who received the sample.');
            }

            $reason = $reason !== '' ? $reason : 'Free sample';
        } elseif ($reason === '') {
            throw new DomainException('Enter a reason.');
        }

        $date = $this->parseDate($date);

        return DB::transaction(function () use ($type, $productId, $quantity, $date, $reason, $note, $recipient, $token, $by) {
            $product = Product::find($productId);

            if (! $product) {
                throw new DomainException('The product no longer exists.');
            }

            $bundle = ProductBundleItem::where('bundle_product_id', $productId)->get();
            $parts  = $bundle->isEmpty()
                ? [['product_id' => $productId, 'qty' => 1]]
                : $bundle->map(fn ($b) => ['product_id' => (int) $b->component_product_id, 'qty' => (int) $b->quantity])->all();

            $rows = collect();

            foreach ($parts as $part) {
                $units = $quantity * $part['qty'];

                DB::table('product_inventory')->insertOrIgnore([
                    'product_id' => $part['product_id'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $onHand = (int) ProductInventory::where('product_id', $part['product_id'])->lockForUpdate()->value('qty_on_hand');
                $name   = Product::whereKey($part['product_id'])->value('name') ?? "Product #{$part['product_id']}";

                if ($onHand < $units) {
                    throw new DomainException("Only {$onHand} of \"{$name}\" on hand, but {$units} needed. Fix the stock count first.");
                }

                $incident = $this->createRow([
                    'type'           => $type,
                    'batch_token'    => $token,
                    'incident_date'  => $date,
                    'product_id'     => $part['product_id'],
                    'product_name'   => $name,
                    'quantity'       => $units,
                    'unit_cost'      => 0,
                    'recipient_name' => $recipient !== '' ? $recipient : null,
                    'reason'         => $reason,
                    'note'           => $note,
                    'created_by'     => $by?->id ?? auth()->id(),
                ], post: false);

                $movement = $this->inventory->record([
                    'product_id'      => $part['product_id'],
                    'type'            => 'adjustment',
                    'quantity'        => -$units,
                    'movement_date'   => $date,
                    'reference_type'  => 'stock_incident',
                    'reference_id'    => $incident->id,
                    'source_key'      => "incident:{$incident->id}",
                    'notes'           => Str::limit(config("finance.incident_types.{$type}.label") . " ({$incident->number}): {$reason}", 250, ''),
                    'created_by'      => $by?->id ?? auth()->id(),
                    'sync_storefront' => (bool) config('finance.incidents.sync_storefront_stock', false),
                ]);

                $incident->update([
                    'unit_cost'             => $movement->unit_cost,
                    'total_cost'            => abs((float) $movement->total_cost),
                    'cost_missing'          => (bool) $movement->cost_missing,
                    'inventory_movement_id' => $movement->id,
                ]);

                $this->postLoss($incident->refresh());
                $rows->push($incident);
            }

            activity('finance')
                ->performedOn($product)
                ->causedBy($by ?? auth()->user())
                ->withProperties(['type' => $type, 'quantity' => $quantity, 'token' => $token])
                ->log('stock_incident_recorded');

            return $rows;
        });
    }

    // ── Courier claims ────────────────────────────────────────

    public function fileClaim(StockIncident $incident, float $amount, ?User $by = null): StockIncident
    {
        $amount = round($amount, 2);

        if ($amount <= 0 || $amount > 99999999) {
            throw new DomainException('Enter a valid claim amount.');
        }

        return DB::transaction(function () use ($incident, $amount, $by) {
            $incident = StockIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if (! $incident->is_claimable) {
                throw new DomainException('A claim cannot be filed for this incident.');
            }

            if (! in_array($incident->claim_status, ['none', 'rejected'], true)) {
                throw new DomainException('A claim is already open for this incident.');
            }

            $incident->update(['claim_status' => 'filed', 'claim_amount' => $amount]);

            activity('finance')->performedOn($incident)->causedBy($by ?? auth()->user())
                ->withProperties(['amount' => $amount])->log('claim_filed');

            return $incident;
        });
    }

    public function recordClaimPayment(StockIncident $incident, float $amount, int $accountId, $date, ?string $ref, string $token, ?User $by = null): StockIncident
    {
        $amount = round($amount, 2);

        if ($amount <= 0 || $amount > 99999999) {
            throw new DomainException('Enter the amount the courier paid.');
        }

        $date = $this->parseDate($date);

        return DB::transaction(function () use ($incident, $amount, $accountId, $date, $ref, $token, $by) {
            $incident = StockIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if (! $incident->is_claimable || ! in_array($incident->claim_status, ['filed', 'partial'], true)) {
                throw new DomainException('There is no open claim to record a payment against.');
            }

            if (! FinancialAccount::whereKey($accountId)->where('is_active', true)->exists()) {
                throw new DomainException('Choose the account that received the money.');
            }

            if (LedgerEntry::where('source_key', "incident:{$incident->id}:claim:{$token}:recovery")->exists()) {
                return $incident; // already recorded (double click / retry)
            }

            $courier = config('finance.couriers.' . $incident->courier, ucfirst((string) $incident->courier));
            $ref     = trim((string) $ref);

            // 1) The recovery reduces the loss on the P&L.
            $this->ledger->post([
                'entry_type'          => 'expense',
                'direction'           => LedgerEntry::IN,
                'amount'              => $amount,
                'entry_date'          => $date,
                'expense_category_id' => $this->categoryId('loss'),
                'expense_type'        => 'direct',
                'product_id'          => $incident->product_id,
                'reference_type'      => 'stock_incident',
                'reference_id'        => $incident->id,
                'source_key'          => "incident:{$incident->id}:claim:{$token}:recovery",
                'description'         => "Claim recovered from {$courier} for {$incident->number}",
                'created_by'          => $by?->id ?? auth()->id(),
            ]);

            // 2) The cash lands in the account (no P&L effect: it is already counted above).
            $this->ledger->post([
                'entry_type'           => 'adjustment',
                'pl_class'             => 'none',
                'direction'            => LedgerEntry::IN,
                'amount'               => $amount,
                'entry_date'           => $date,
                'financial_account_id' => $accountId,
                'reference_type'       => 'stock_incident',
                'reference_id'         => $incident->id,
                'source_key'           => "incident:{$incident->id}:claim:{$token}:cash",
                'description'          => "Compensation from {$courier} ({$incident->number})" . ($ref !== '' ? " · {$ref}" : ''),
                'created_by'           => $by?->id ?? auth()->id(),
            ]);

            $received = round((float) $incident->claim_received + $amount, 2);

            $incident->update([
                'claim_received' => $received,
                'claim_status'   => $received >= (float) $incident->claim_amount - 0.004 ? 'paid' : 'partial',
            ]);

            activity('finance')->performedOn($incident)->causedBy($by ?? auth()->user())
                ->withProperties(['amount' => $amount, 'account_id' => $accountId])->log('claim_paid');

            return $incident;
        });
    }

    public function rejectClaim(StockIncident $incident, ?User $by = null): StockIncident
    {
        return DB::transaction(function () use ($incident, $by) {
            $incident = StockIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if (! in_array($incident->claim_status, ['filed', 'partial'], true)) {
                throw new DomainException('There is no open claim to reject.');
            }

            $incident->update(['claim_status' => 'rejected']);

            activity('finance')->performedOn($incident)->causedBy($by ?? auth()->user())->log('claim_rejected');

            return $incident;
        });
    }

    // ── Reverse ("found later" / entered by mistake) ──────────

    /** Reverses the whole batch the incident belongs to. */
    public function reverse(StockIncident $incident, string $reason, $date = null, ?User $by = null): Collection
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse an incident.');
        }

        return DB::transaction(function () use ($incident, $reason, $date, $by) {
            $first = StockIncident::whereKey($incident->id)->lockForUpdate()->firstOrFail();

            if (! $first->isPosted()) {
                throw new DomainException('This incident has already been reversed.');
            }

            $rows = StockIncident::where('batch_token', $first->batch_token)
                ->where('status', StockIncident::STATUS_POSTED)
                ->lockForUpdate()
                ->get();

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($first->incident_date)) {
                throw new DomainException('The reversal cannot be dated before the incident.');
            }

            $counters = []; // [finance_item_id][counter] => sold units

            foreach ($rows as $row) {
                $entries = LedgerEntry::query()
                    ->where('reference_type', 'stock_incident')
                    ->where('reference_id', $row->id)
                    ->whereNull('reverses_entry_id')
                    ->whereDoesntHave('reversedBy')
                    ->get();

                foreach ($entries as $entry) {
                    $this->ledger->reverse($entry, $reason, $date);
                }

                if ($row->inventory_movement_id && $row->product_id) {
                    $this->inventory->record([
                        'product_id'      => $row->product_id,
                        'type'            => 'adjustment',
                        'quantity'        => (int) $row->quantity,
                        'unit_cost'       => (float) $row->unit_cost,
                        'movement_date'   => $date,
                        'reference_type'  => 'stock_incident',
                        'reference_id'    => $row->id,
                        'source_key'      => "incident_reversal:{$row->id}",
                        'notes'           => "Reversed {$row->number}: {$reason}",
                        'created_by'      => $by?->id ?? auth()->id(),
                        'sync_storefront' => (bool) config('finance.incidents.sync_storefront_stock', false),
                    ]);
                }

                if ($row->order_finance_item_id && ($counter = config("finance.incident_types.{$row->type}.counter"))) {
                    $counters[$row->order_finance_item_id][$counter] = max(
                        $counters[$row->order_finance_item_id][$counter] ?? 0,
                        (int) $row->item_qty
                    );
                }

                $row->update([
                    'status'         => StockIncident::STATUS_REVERSED,
                    'reversed_by'    => $by?->id ?? auth()->id(),
                    'reversed_at'    => now(),
                    'reverse_reason' => $reason,
                ]);
            }

            foreach ($counters as $itemId => $byCounter) {
                foreach ($byCounter as $counter => $qty) {
                    OrderFinanceItem::whereKey($itemId)->where($counter, '>=', $qty)->decrement($counter, $qty);
                }
            }

            foreach ($rows->pluck('order_id')->filter()->unique() as $orderId) {
                $this->restoreOrder((int) $orderId, $first->number, $reason);
            }

            activity('finance')->performedOn($first)->causedBy($by ?? auth()->user())
                ->withProperties(['reason' => $reason])->log('stock_incident_reversed');

            return $rows;
        });
    }

    // ── Internals ─────────────────────────────────────────────

    protected function restoreOrder(int $orderId, string $number, string $reason): void
    {
        $order = Order::whereKey($orderId)->lockForUpdate()->first();

        if (! $order) {
            return;
        }

        if ($order->status === 'lost') {
            $previous = OrderStatusHistory::where('order_id', $order->id)
                ->where('status', '!=', 'lost')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('status') ?: 'processing';

            $order->update(['status' => $previous]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $previous,
                'note'       => Str::limit("Incident {$number} reversed: {$reason}", 250),
                'created_at' => now(),
            ]);
        }

        if ($finance = OrderFinance::where('order_id', $order->id)->first()) {
            $this->costing->refreshStatus($finance);
        }
    }

    protected function createRow(array $data, bool $post = true): StockIncident
    {
        $total = round((int) $data['quantity'] * (float) $data['unit_cost'], 2);

        $incident = StockIncident::create($data + [
            'number'       => $this->nextNumber(),
            'status'       => StockIncident::STATUS_POSTED,
            'claim_status' => 'none',
            'total_cost'   => $total,
            'cost_missing' => (float) $data['unit_cost'] <= 0,
        ]);

        if ($post) {
            $this->postLoss($incident);
        }

        return $incident;
    }

    protected function postLoss(StockIncident $incident): void
    {
        if ((float) $incident->total_cost < 0.005) {
            return; // cost unknown: the row still records the history, flagged "cost missing"
        }

        $def      = config("finance.incident_types.{$incident->type}", []);
        $category = $def['category'] ?? 'loss';

        $this->ledger->post([
            'entry_type'          => 'expense',
            'direction'           => LedgerEntry::OUT,
            'amount'              => (float) $incident->total_cost,
            'entry_date'          => $incident->incident_date,
            'expense_category_id' => $this->categoryId($category),
            'expense_type'        => $category === 'sample' ? 'indirect' : 'direct',
            'product_id'          => $incident->product_id,
            'reference_type'      => 'stock_incident',
            'reference_id'        => $incident->id,
            'source_key'          => "incident:{$incident->id}:loss",
            'description'         => ($def['label'] ?? 'Stock incident') . ": {$incident->quantity} × {$incident->product_name}"
                . ($incident->order_number ? " (Order {$incident->order_number})" : '')
                . " [{$incident->number}]",
            'created_by'          => $incident->created_by,
        ]);
    }

    protected function categoryId(string $key): ?int
    {
        $slug = config("finance.incidents.categories.{$key}");

        return $slug ? ExpenseCategory::where('slug', $slug)->value('id') : null;
    }

    protected function nextNumber(): string
    {
        do {
            $candidate = 'INC-' . now()->format('ym') . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (StockIncident::where('number', $candidate)->exists());

        return $candidate;
    }

    protected function definition(string $type, string $kind): array
    {
        $def = config("finance.incident_types.{$type}");

        if (! $def || ($def['kind'] ?? null) !== $kind) {
            throw new DomainException('Choose a valid incident type.');
        }

        return $def;
    }

    protected function existing(string $token): Collection
    {
        return StockIncident::where('batch_token', $token)->get();
    }

    protected function parseDate($date): Carbon
    {
        $date = Carbon::parse($date ?? now())->startOfDay();

        if ($date->isFuture()) {
            throw new DomainException('The date cannot be in the future.');
        }

        return $date;
    }

    protected function assertReportable(Order $order): void
    {
        if (! $order->courier && ! $order->isDirectDelivery()) {
            throw new DomainException("Order {$order->order_number} has no courier or direct delivery set, so its goods have not left the warehouse yet. For goods lost on your side use \"Lost by us\".");
        }

        if (! in_array($order->status, self::REPORTABLE_STATUSES, true)) {
            throw new DomainException("Order {$order->order_number} is {$order->status}. Only parcels that have left the warehouse can be reported.");
        }
    }
}
