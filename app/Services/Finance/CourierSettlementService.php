<?php

namespace App\Services\Finance;

use App\Models\Finance\CourierSettlement;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\OrderFinance;
use App\Models\Finance\OrderFinanceItem;
use App\Models\Order;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CourierSettlementService
{
    public function __construct(
        protected LedgerService $ledger,
        protected OrderCostingService $costing
    ) {
    }

    /** Delivered orders that no posted settlement covers yet (the courier still owes you). */
    public function unsettledDeliveredQuery(?string $courier = null)
    {
        $start = FinanceSetting::get('orders_start_date');

        return Order::query()
            ->where('status', 'delivered')
            ->whereNotIn('id', CourierSettlementLine::where('status', 'posted')->select('order_id'))
            ->when($start, fn ($q) => $q->whereDate('created_at', '>=', $start))
            ->when($courier !== null && $courier !== '', fn ($q) => $courier === 'direct'
                ? $q->whereNull('courier')
                : $q->where('courier', $courier));
    }

    /**
     * Record one courier payout statement.
     *
     * $header: courier, settlement_date, financial_account_id?, statement_ref?, other_charge?, notes?, idempotency_key?
     * $lines : order_id, outcome (delivered|partial|returned), collected_amount, delivery_charge?, cod_fee?,
     *          return_charge?, delivered_items? [order_item_id => qty] (partial only)
     */
    public function create(array $header, array $lines, ?User $by = null): CourierSettlement
    {
        $key = $header['idempotency_key'] ?? null;

        if ($key && ($existing = CourierSettlement::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        $courier = (string) ($header['courier'] ?? '');

        if (! array_key_exists($courier, config('finance.couriers'))) {
            throw new DomainException('Choose a courier.');
        }

        if (empty($lines)) {
            throw new DomainException('Add at least one parcel.');
        }

        $orderIds = collect($lines)->pluck('order_id')->map(fn ($id) => (int) $id);

        if ($orderIds->count() !== $orderIds->unique()->count()) {
            throw new DomainException('A parcel is listed twice.');
        }

        $other = round((float) ($header['other_charge'] ?? 0), 2);

        if ($other < 0) {
            throw new DomainException('Other deductions cannot be negative.');
        }

        $date      = Carbon::parse($header['settlement_date'] ?? now())->startOfDay();
        $accountId = ! empty($header['financial_account_id']) ? (int) $header['financial_account_id'] : null;

        try {
            return DB::transaction(function () use ($header, $lines, $orderIds, $courier, $other, $date, $accountId, $by, $key) {
                $orders = Order::with('items')->whereIn('id', $orderIds)->lockForUpdate()->get()->keyBy('id');

                if ($orders->count() !== $orderIds->count()) {
                    throw new DomainException('A selected order no longer exists.');
                }

                $already = CourierSettlementLine::whereIn('order_id', $orderIds)->where('status', 'posted')->pluck('order_number');

                if ($already->isNotEmpty()) {
                    throw new DomainException('Already on a settlement: ' . $already->take(5)->implode(', ') . '.');
                }

                $prepared       = [];
                $totalCollected = 0.0;
                $parcelCharges  = 0.0;

                foreach ($lines as $line) {
                    $order = $orders->get((int) $line['order_id']);

                    if ($courier !== 'direct' && $order->isDirectDelivery()) {
                        throw new DomainException("Order {$order->order_number} is a direct delivery. Settle it under \"" . config('finance.couriers.direct') . '".');
                    }

                    if ($courier !== 'direct' && $order->courier && $order->courier !== $courier) {
                        throw new DomainException("Order {$order->order_number} was booked with " . ucfirst($order->courier) . ', not ' . config("finance.couriers.{$courier}") . '.');
                    }

                    $outcome = (string) ($line['outcome'] ?? '');

                    if (! array_key_exists($outcome, config('finance.settlement_outcomes'))) {
                        throw new DomainException('Choose an outcome for every parcel.');
                    }

                    $collected = round((float) ($line['collected_amount'] ?? 0), 2);
                    $delivery  = round((float) ($line['delivery_charge'] ?? 0), 2);
                    $cod       = round((float) ($line['cod_fee'] ?? 0), 2);
                    $returnFee = round((float) ($line['return_charge'] ?? 0), 2);

                    if (min($collected, $delivery, $cod, $returnFee) < 0) {
                        throw new DomainException("Order {$order->order_number}: amounts cannot be negative.");
                    }

                    if ($outcome !== 'returned' && $collected <= 0) {
                        throw new DomainException("Order {$order->order_number}: enter the amount the courier collected.");
                    }

                    $finance = $this->costing->ensureForSettlement($order);
                    $finance->load('items');

                    // A "partial delivery" where nothing was handed over is really a returned
                    // parcel for which the courier only collected a fee. Post it as returned:
                    // no product revenue, no cost of goods, and the cash offsets the return cost.
                    if ($outcome === 'partial'
                        && collect((array) ($line['delivered_items'] ?? []))->sum(fn ($qty) => max(0, (int) $qty)) <= 0) {
                        $outcome = 'returned';
                    }

                    $delivered = $this->deliveredMap($order, $finance, $outcome, (array) ($line['delivered_items'] ?? []));

                    $prepared[] = compact('order', 'finance', 'outcome', 'collected', 'delivery', 'cod', 'returnFee', 'delivered');

                    $totalCollected += $collected;
                    $parcelCharges  += $delivery + $cod + $returnFee;
                }

                $totalCollected = round($totalCollected, 2);
                $parcelCharges  = round($parcelCharges, 2);
                $net            = round($totalCollected - $parcelCharges - $other, 2);

                if (abs($net) >= 0.005 && ! $accountId) {
                    throw new DomainException('Choose the account that received the payout.');
                }

                $settlement = CourierSettlement::create([
                    'idempotency_key'      => $key,
                    'courier'              => $courier,
                    'settlement_date'      => $date->toDateString(),
                    'statement_ref'        => $header['statement_ref'] ?? null,
                    'financial_account_id' => $accountId,
                    'total_collected'      => $totalCollected,
                    'other_charge'         => $other,
                    'total_charges'        => round($parcelCharges + $other, 2),
                    'net_payout'           => $net,
                    'parcel_count'         => count($prepared),
                    'status'               => CourierSettlement::STATUS_POSTED,
                    'notes'                => $header['notes'] ?? null,
                    'created_by'           => $by?->id,
                ]);

                $base = [
                    'entry_date'     => $date,
                    'reference_type' => 'courier_settlement',
                    'reference_id'   => $settlement->id,
                    'created_by'     => $by?->id,
                ];

                $post = fn (array $extra) => $this->ledger->post($extra + $base);

                foreach ($prepared as $p) {
                    /** @var Order $order */
                    $order   = $p['order'];
                    $finance = $p['finance'];

                    $row = $settlement->lines()->create([
                        'order_id'         => $order->id,
                        'order_number'     => $order->order_number,
                        'outcome'          => $p['outcome'],
                        'collected_amount' => $p['collected'],
                        'delivery_charge'  => $p['delivery'],
                        'cod_fee'          => $p['cod'],
                        'return_charge'    => $p['returnFee'],
                        'delivered_items'  => collect($p['delivered'])
                            ->map(fn ($qty, $id) => ['finance_item_id' => (int) $id, 'qty' => (int) $qty])
                            ->values()
                            ->all(),
                        'status'           => 'posted',
                    ]);

                    $label = "Order {$order->order_number}";

                    if ($p['outcome'] === 'returned') {
                        // A returned parcel earns no product revenue. If the customer still
                        // paid something toward the return (and the courier forwarded it),
                        // that cash offsets the return-shipping cost — it is not a sale.
                        if ($p['collected'] >= 0.005) {
                            $post([
                                'entry_type'          => 'expense',
                                'direction'           => LedgerEntry::IN,
                                'amount'              => $p['collected'],
                                'expense_category_id' => $this->categoryId(config('finance.courier_categories.return_charge')),
                                'expense_type'        => 'direct',
                                'source_key'          => "settlement:{$settlement->id}:line:{$row->id}:return_reimbursement",
                                'description'         => "{$label}: customer paid toward the return",
                            ]);
                        }
                    } else {
                        foreach ($this->allocateRevenue($order, $finance, $p['delivered'], $p['collected']) as $part) {
                            $post([
                                'entry_type'  => 'revenue',
                                'direction'   => LedgerEntry::IN,
                                'amount'      => $part['amount'],
                                'product_id'  => $part['product_id'],
                                'source_key'  => "settlement:{$settlement->id}:line:{$row->id}:rev:{$part['key']}",
                                'description' => "{$label}: {$part['label']}",
                            ]);
                        }
                    }

                    foreach ($finance->items as $item) {
                        $qty = (int) ($p['delivered'][$item->id] ?? 0);

                        if ($qty <= 0) {
                            continue;
                        }

                        $cost = round($qty * (float) $item->unit_cost, 2);

                        if ($cost >= 0.005) {
                            $post([
                                'entry_type'  => 'cogs',
                                'direction'   => LedgerEntry::OUT,
                                'amount'      => $cost,
                                'product_id'  => $item->product_id,
                                'source_key'  => "settlement:{$settlement->id}:line:{$row->id}:cogs:{$item->id}",
                                'description' => "{$label}: cost of {$qty} × {$item->product_name}",
                            ]);
                        }

                        $item->increment('qty_delivered', $qty);
                    }

                    $productId = $finance->items->count() === 1 ? $finance->items->first()->product_id : null;

                    foreach ([
                        ['delivery', $p['delivery'], 'delivery_fee', 'courier delivery charge'],
                        ['cod', $p['cod'], 'cod_fee', 'COD charge'],
                        ['return', $p['returnFee'], 'return_charge', 'return shipping charge'],
                    ] as [$suffix, $amount, $categoryKey, $text]) {
                        if ($amount < 0.005) {
                            continue;
                        }

                        $post([
                            'entry_type'          => 'expense',
                            'direction'           => LedgerEntry::OUT,
                            'amount'              => $amount,
                            'expense_category_id' => $this->categoryId(config("finance.courier_categories.{$categoryKey}")),
                            'expense_type'        => 'direct',
                            'product_id'          => $productId,
                            'source_key'          => "settlement:{$settlement->id}:line:{$row->id}:fee:{$suffix}",
                            'description'         => "{$label}: {$text}",
                        ]);
                    }

                    $this->costing->refreshStatus($finance);

                    // The payout is recorded against an account, so the customer's COD cash
                    // is now actually received. Returned parcels collected nothing, so they stay unpaid.
                    if ($p['outcome'] !== 'returned' && $p['collected'] >= 0.005) {
                        $order->markPaidByCourierPayout("courier settlement {$settlement->number}");
                    }
                }

                $courierLabel = config("finance.couriers.{$courier}");
                $ref          = ! empty($header['statement_ref']) ? " ({$header['statement_ref']})" : '';

                if ($other >= 0.005) {
                    $post([
                        'entry_type'          => 'expense',
                        'direction'           => LedgerEntry::OUT,
                        'amount'              => $other,
                        'expense_category_id' => $this->categoryId(config('finance.courier_categories.delivery_fee')),
                        'expense_type'        => 'direct',
                        'source_key'          => "settlement:{$settlement->id}:other",
                        'description'         => "{$courierLabel}: other deductions{$ref}",
                    ]);
                }

                if (abs($net) >= 0.005) {
                    $post([
                        'entry_type'           => 'courier_settlement',
                        'direction'            => $net > 0 ? LedgerEntry::IN : LedgerEntry::OUT,
                        'amount'               => abs($net),
                        'financial_account_id' => $accountId,
                        'source_key'           => "settlement:{$settlement->id}:payout",
                        'description'          => "{$courierLabel} payout{$ref}",
                    ]);
                }

                activity('finance')
                    ->performedOn($settlement)
                    ->causedBy($by ?? auth()->user())
                    ->withProperties(['parcels' => count($prepared), 'net' => $net])
                    ->log('settlement_posted');

                return $settlement->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($key && ($existing = CourierSettlement::where('idempotency_key', $key)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    /**
     * Undo a settlement: every ledger entry is reversed and the parcels go back to
     * "awaiting payout" (or "awaiting a return decision").
     */
    public function reverse(CourierSettlement $settlement, string $reason, $date = null, ?User $by = null): CourierSettlement
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a settlement.');
        }

        return DB::transaction(function () use ($settlement, $reason, $date, $by) {
            $settlement = CourierSettlement::whereKey($settlement->id)->lockForUpdate()->firstOrFail();

            if (! $settlement->isPosted()) {
                throw new DomainException('This settlement has already been reversed.');
            }

            $adjustedLater = \App\Models\OrderAdjustment::approved()
                ->whereIn('order_id', $settlement->lines()->where('status', 'posted')->pluck('order_id'))
                ->where('reviewed_at', '>', $settlement->created_at)
                ->exists();

            if ($adjustedLater) {
                throw new DomainException('Orders in this settlement were adjusted after it was posted. Reverse those adjustments first (paid refunds cannot be reversed).');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($settlement->settlement_date)) {
                throw new DomainException('The reversal cannot be dated before the settlement.');
            }

            $entries = LedgerEntry::query()
                ->where('reference_type', 'courier_settlement')
                ->where('reference_id', $settlement->id)
                ->whereNull('reverses_entry_id')
                ->whereDoesntHave('reversedBy')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason, $date);
            }

            $orderIds = [];

            foreach ($settlement->lines()->where('status', 'posted')->get() as $line) {
                foreach ((array) $line->delivered_items as $row) {
                    OrderFinanceItem::whereKey($row['finance_item_id'])
                        ->where('qty_delivered', '>=', (int) $row['qty'])
                        ->decrement('qty_delivered', (int) $row['qty']);
                }

                $line->update(['status' => 'reversed']);
                $orderIds[] = $line->order_id;
            }

            $settlement->update([
                'status'         => CourierSettlement::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            foreach (OrderFinance::whereIn('order_id', $orderIds)->get() as $finance) {
                $this->costing->refreshStatus($finance);
            }

            // Only orders this settlement itself marked paid go back to unpaid.
            foreach (Order::whereIn('id', $orderIds)->get() as $order) {
                $order->revertPaidByCourierPayout("courier settlement {$settlement->number}");
            }

            return $settlement;
        });
    }

    // ── Internals ─────────────────────────────────────────────

    /** @return array<int, int> order_finance_items.id => units delivered by this settlement */
    protected function deliveredMap(Order $order, OrderFinance $finance, string $outcome, array $input): array
    {
        $pendingTotal = $finance->items->sum(fn ($item) => $item->pendingUnits());

        if ($pendingTotal <= 0) {
            throw new DomainException("Order {$order->order_number} has no units left to settle.");
        }

        if ($outcome === 'returned') {
            return [];
        }

        $map = [];

        if ($outcome === 'delivered') {
            foreach ($finance->items as $item) {
                if ($item->pendingUnits() > 0) {
                    $map[$item->id] = $item->pendingUnits();
                }
            }

            return $map;
        }

        $byOrderItem = $finance->items->keyBy('order_item_id');
        $sum         = 0;

        foreach ($input as $orderItemId => $qty) {
            $item = $byOrderItem->get((int) $orderItemId);
            $qty  = (int) $qty;

            if (! $item || $qty <= 0) {
                continue;
            }

            if ($qty > $item->pendingUnits()) {
                throw new DomainException("Order {$order->order_number}: more \"{$item->product_name}\" delivered than were sent.");
            }

            $map[$item->id] = $qty;
            $sum += $qty;
        }

        if ($sum <= 0 || $sum >= $pendingTotal) {
            throw new DomainException("Order {$order->order_number}: for a partly delivered parcel, enter how many of each item were delivered (fewer than the total).");
        }

        return $map;
    }

    /**
     * Split the cash actually collected across the delivered products and the delivery charge.
     * Discounts are spread in proportion; if the collected cash differs from what was expected,
     * every part is scaled so the parts always add up to exactly the collected amount.
     *
     * @return array<int, array{key:string, product_id:?int, label:string, amount:float}>
     */
    protected function allocateRevenue(Order $order, OrderFinance $finance, array $delivered, float $collected): array
    {
        if ($collected <= 0) {
            return [];
        }

        $subtotal = (float) $order->items->sum('subtotal');
        $shipping = (float) $order->shipping_cost;
        $total    = (float) $order->total;
        $discount = max(0.0, $subtotal + $shipping - $total);
        $factor   = $subtotal > 0 ? max(0.0, 1 - $discount / $subtotal) : 1.0;

        $parts = [];

        foreach ($finance->items as $item) {
            $qty = (int) ($delivered[$item->id] ?? 0);

            if ($qty <= 0) {
                continue;
            }

            $parts[] = [
                'key'        => "item{$item->id}",
                'product_id' => $item->product_id,
                'label'      => $item->product_name,
                'weight'     => $qty * (float) $item->unit_price * $factor,
            ];
        }

        if (empty($parts)) {
            return [];
        }

        if ($shipping > 0) {
            $parts[] = ['key' => 'ship', 'product_id' => null, 'label' => 'Delivery charge', 'weight' => $shipping];
        }

        $expected = array_sum(array_column($parts, 'weight'));

        if ($expected <= 0) {
            return [['key' => 'all', 'product_id' => $parts[0]['product_id'], 'label' => $parts[0]['label'], 'amount' => round($collected, 2)]];
        }

        $result   = [];
        $assigned = 0.0;
        $largest  = 0;

        foreach ($parts as $i => $part) {
            $amount = round($collected * $part['weight'] / $expected, 2);

            $result[] = ['key' => $part['key'], 'product_id' => $part['product_id'], 'label' => $part['label'], 'amount' => $amount];
            $assigned += $amount;

            if ($part['weight'] > $parts[$largest]['weight']) {
                $largest = $i;
            }
        }

        $result[$largest]['amount'] = round($result[$largest]['amount'] + ($collected - $assigned), 2);

        return array_values(array_filter($result, fn ($r) => $r['amount'] >= 0.005));
    }

    protected function categoryId(?string $slug): ?int
    {
        return $slug ? ExpenseCategory::where('slug', $slug)->value('id') : null;
    }
}
