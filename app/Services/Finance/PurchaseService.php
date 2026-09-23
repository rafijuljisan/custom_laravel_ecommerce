<?php

namespace App\Services\Finance;

use App\Models\Finance\InventoryMovement;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\ProductInventory;
use App\Models\Finance\Purchase;
use App\Models\Finance\PurchaseItem;
use App\Models\Finance\PurchasePayment;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected LedgerService $ledger,
        protected InventoryService $inventory
    ) {
    }

    /**
     * Receive stock from a vendor. Stock and average cost update immediately,
     * whether or not it has been paid. Extra charges (freight, handling) are spread
     * over the lines in proportion to their value and become part of the stock cost.
     *
     * @param array $data    vendor_id, purchase_date, reference_no?, extra_cost?, notes?, idempotency_key?
     * @param array $lines   [{product_id, quantity, unit_cost}, ...]
     * @param array|null $payment  optional first payment: amount, financial_account_id, payment_date?, reference?
     */
    public function create(array $data, array $lines, ?array $payment = null, ?User $by = null): Purchase
    {
        $key = $data['idempotency_key'] ?? null;

        if ($key && ($existing = Purchase::where('idempotency_key', $key)->first())) {
            return $existing;
        }

        if (empty($lines)) {
            throw new DomainException('Add at least one product.');
        }

        $products  = Product::whereIn('id', collect($lines)->pluck('product_id')->unique())->get()->keyBy('id');
        $bundleIds = ProductBundleItem::whereIn('bundle_product_id', $products->keys())->pluck('bundle_product_id')->all();

        $rows = [];

        foreach ($lines as $line) {
            $product = $products->get((int) $line['product_id']);

            if (! $product) {
                throw new DomainException('A selected product no longer exists.');
            }

            if (in_array($product->id, $bundleIds, true)) {
                throw new DomainException("\"{$product->name}\" is a bundle. Purchase its components instead.");
            }

            $qty  = (int) $line['quantity'];
            $cost = round((float) $line['unit_cost'], 2);

            if ($qty <= 0) {
                throw new DomainException('Every line needs a quantity of at least 1.');
            }

            if ($cost < 0) {
                throw new DomainException('A unit cost cannot be negative.');
            }

            $rows[] = [
                'product'    => $product,
                'qty'        => $qty,
                'cost'       => $cost,
                'line_total' => round($qty * $cost, 2),
            ];
        }

        $subtotal = round(array_sum(array_column($rows, 'line_total')), 2);
        $extra    = round((float) ($data['extra_cost'] ?? 0), 2);

        if ($extra < 0) {
            throw new DomainException('Extra charges cannot be negative.');
        }

        $total = round($subtotal + $extra, 2);

        // Spread the extra charges over the lines (last line takes the rounding remainder).
        $weights   = array_map(fn ($r) => $subtotal > 0 ? $r['line_total'] : $r['qty'], $rows);
        $weightSum = array_sum($weights);
        $allocated = 0.0;
        $last      = count($rows) - 1;

        foreach ($rows as $i => $r) {
            $alloc = $i === $last
                ? round($extra - $allocated, 2)
                : round($extra * $weights[$i] / $weightSum, 2);

            $allocated += $alloc;

            $rows[$i]['alloc']  = $alloc;
            $rows[$i]['landed'] = round(($r['line_total'] + $alloc) / $r['qty'], 4);
        }

        try {
            return DB::transaction(function () use ($data, $rows, $subtotal, $extra, $total, $payment, $by, $key) {
                $purchase = Purchase::create([
                    'idempotency_key' => $key,
                    'vendor_id'       => (int) $data['vendor_id'],
                    'purchase_date'   => Carbon::parse($data['purchase_date'])->toDateString(),
                    'reference_no'    => $data['reference_no'] ?? null,
                    'subtotal'        => $subtotal,
                    'extra_cost'      => $extra,
                    'total'           => $total,
                    'paid_amount'     => 0,
                    'payment_status'  => 'unpaid',
                    'status'          => Purchase::STATUS_RECEIVED,
                    'notes'           => $data['notes'] ?? null,
                    'created_by'      => $by?->id,
                ]);

                foreach ($rows as $r) {
                    $item = PurchaseItem::create([
                        'purchase_id'      => $purchase->id,
                        'product_id'       => $r['product']->id,
                        'product_name'     => $r['product']->name,
                        'quantity'         => $r['qty'],
                        'unit_cost'        => $r['cost'],
                        'line_total'       => $r['line_total'],
                        'allocated_extra'  => $r['alloc'],
                        'landed_unit_cost' => $r['landed'],
                    ]);

                    $this->inventory->record([
                        'product_id'      => $r['product']->id,
                        'type'            => 'purchase',
                        'quantity'        => $r['qty'],
                        'unit_cost'       => $r['landed'],
                        'movement_date'   => $purchase->purchase_date,
                        'reference_type'  => 'purchase',
                        'reference_id'    => $purchase->id,
                        'source_key'      => "purchase_item:{$item->id}",
                        'notes'           => "Purchase {$purchase->number}",
                        'created_by'      => $by?->id,
                        'sync_storefront' => true,
                    ]);
                }

                if ($payment && (float) ($payment['amount'] ?? 0) > 0) {
                    $this->addPayment($purchase, $payment, $by);
                }

                return $purchase->refresh();
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($key && ($existing = Purchase::where('idempotency_key', $key)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    /** Pay a vendor (fully or partly). Posts a supplier_payment (cash out) to the ledger. */
    public function addPayment(Purchase $purchase, array $data, ?User $by = null): PurchasePayment
    {
        return DB::transaction(function () use ($purchase, $data, $by) {
            $purchase = Purchase::with('vendor')->whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if (! $purchase->isReceived()) {
                throw new DomainException('This purchase has been voided.');
            }

            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                throw new DomainException('The payment must be greater than zero.');
            }

            if ($amount - $purchase->balance_due > 0.004) {
                throw new DomainException('The payment is more than the balance due (' . number_format($purchase->balance_due, 2) . ').');
            }

            $date = Carbon::parse($data['payment_date'] ?? now())->startOfDay();

            $payment = PurchasePayment::create([
                'purchase_id'          => $purchase->id,
                'payment_date'         => $date->toDateString(),
                'financial_account_id' => (int) $data['financial_account_id'],
                'amount'               => $amount,
                'reference'            => $data['reference'] ?? null,
                'status'               => PurchasePayment::STATUS_POSTED,
                'created_by'           => $by?->id,
            ]);

            $entry = $this->ledger->post([
                'entry_type'           => 'supplier_payment',
                'direction'            => LedgerEntry::OUT,
                'amount'               => $amount,
                'entry_date'           => $date,
                'financial_account_id' => $payment->financial_account_id,
                'reference_type'       => 'purchase_payment',
                'reference_id'         => $payment->id,
                'source_key'           => "purchase_payment:{$payment->id}",
                'description'          => "Payment for {$purchase->number} ({$purchase->vendor?->name})",
                'meta'                 => ['purchase_id' => $purchase->id, 'vendor_id' => $purchase->vendor_id],
                'created_by'           => $by?->id,
            ]);

            $payment->update(['ledger_entry_id' => $entry->id]);

            $this->refreshPaymentStatus($purchase);

            return $payment;
        });
    }

    public function reversePayment(PurchasePayment $payment, string $reason, $date = null, ?User $by = null): PurchasePayment
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a payment.');
        }

        return DB::transaction(function () use ($payment, $reason, $date, $by) {
            $payment = PurchasePayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if (! $payment->isPosted()) {
                throw new DomainException('This payment has already been reversed.');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($payment->payment_date)) {
                throw new DomainException('The reversal cannot be dated before the payment.');
            }

            $this->ledger->reverse(LedgerEntry::findOrFail($payment->ledger_entry_id), $reason, $date);

            $payment->update([
                'status'         => PurchasePayment::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            $this->refreshPaymentStatus(Purchase::whereKey($payment->purchase_id)->lockForUpdate()->firstOrFail());

            return $payment;
        });
    }

    /**
     * Cancel a purchase: its stock is taken back out at the original cost.
     * Refused if any of that stock has already been sold or used, or if payments are still active.
     */
    public function void(Purchase $purchase, string $reason, ?User $by = null): Purchase
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to void a purchase.');
        }

        return DB::transaction(function () use ($purchase, $reason, $by) {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();

            if (! $purchase->isReceived()) {
                throw new DomainException('This purchase has already been voided.');
            }

            if ($purchase->payments()->where('status', PurchasePayment::STATUS_POSTED)->exists()) {
                throw new DomainException('Reverse this purchase\'s payments first, then void it.');
            }

            $items = $purchase->items()->get();

            $needed = $items->groupBy('product_id')->map(fn ($g) => (int) $g->sum('quantity'));

            $onHand = ProductInventory::whereIn('product_id', $needed->keys())
                ->lockForUpdate()
                ->pluck('qty_on_hand', 'product_id');

            foreach ($needed as $productId => $qty) {
                if ((int) ($onHand[$productId] ?? 0) < $qty) {
                    $name = $items->firstWhere('product_id', $productId)?->product_name ?? "Product #{$productId}";

                    throw new DomainException("Cannot void: some of the \"{$name}\" from this purchase has already been sold or used. Use a stock adjustment instead.");
                }
            }

            foreach ($items as $item) {
                $original = InventoryMovement::where('source_key', "purchase_item:{$item->id}")->first();

                $this->inventory->record([
                    'product_id'      => $item->product_id,
                    'type'            => 'purchase_void',
                    'quantity'        => -$item->quantity,
                    'unit_cost'       => $item->landed_unit_cost,
                    'movement_date'   => now(),
                    'reference_type'  => 'purchase',
                    'reference_id'    => $purchase->id,
                    'source_key'      => "purchase_item_void:{$item->id}",
                    'notes'           => "Void of {$purchase->number}: {$reason}",
                    'created_by'      => $by?->id,
                    'sync_storefront' => true,
                ]);

                // A cost correction booked when this purchase arrived is undone with it.
                if ($original && abs((float) $original->cost_variance) >= 0.005) {
                    $variance = LedgerEntry::where('source_key', "inventory_variance:{$original->id}")->first();

                    if ($variance && ! $variance->reversedBy()->exists()) {
                        $this->ledger->reverse($variance, "Purchase {$purchase->number} voided");
                    }
                }
            }

            $purchase->update([
                'status'      => Purchase::STATUS_VOIDED,
                'voided_by'   => $by?->id,
                'voided_at'   => now(),
                'void_reason' => $reason,
            ]);

            return $purchase;
        });
    }

    protected function refreshPaymentStatus(Purchase $purchase): void
    {
        $paid  = round((float) $purchase->payments()->where('status', PurchasePayment::STATUS_POSTED)->sum('amount'), 2);
        $total = (float) $purchase->total;

        $status = match (true) {
            $paid <= 0.004              => 'unpaid',
            $paid >= $total - 0.004     => 'paid',
            default                     => 'partial',
        };

        $purchase->update(['paid_amount' => $paid, 'payment_status' => $status]);
    }
}
