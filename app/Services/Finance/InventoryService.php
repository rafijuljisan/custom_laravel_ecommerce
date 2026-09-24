<?php

namespace App\Services\Finance;

use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\InventoryMovement;
use App\Models\Finance\LedgerEntry;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\ProductInventory;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Perpetual inventory with weighted-average cost, per product.
 *
 * Costs are computed in the order movements are entered (backdating a movement
 * does not re-cost earlier ones).
 */
class InventoryService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Record one stock movement.
     *
     * Required : product_id, type, quantity (signed, non-zero)
     * Inbound  : unit_cost required (the cost of the stock arriving)
     * Outbound : unit_cost optional. Default is the current average cost, then the
     *            product's fallback cost. Stock may go negative (sold before purchase);
     *            when the real cost arrives, the difference is posted as a COGS correction.
     * Optional : movement_date, reference_type, reference_id, source_key (idempotent),
     *            notes, created_by, sync_storefront (mirror the change on products.stock_quantity)
     */
    public function record(array $data): InventoryMovement
    {
        $type = (string) ($data['type'] ?? '');

        if (! array_key_exists($type, config('finance.movement_types'))) {
            throw new InvalidArgumentException("Unknown stock movement type [{$type}].");
        }

        $qty = (int) ($data['quantity'] ?? 0);

        if ($qty === 0) {
            throw new InvalidArgumentException('Quantity cannot be zero.');
        }

        $productId = (int) ($data['product_id'] ?? 0);
        $sourceKey = $data['source_key'] ?? null;

        try {
            return DB::transaction(function () use ($data, $type, $qty, $productId, $sourceKey) {
                if ($sourceKey && ($existing = InventoryMovement::where('source_key', $sourceKey)->first())) {
                    return $existing;
                }

                $product = Product::find($productId);

                if (! $product) {
                    throw new DomainException('The product no longer exists.');
                }

                if (ProductBundleItem::where('bundle_product_id', $productId)->exists()) {
                    throw new DomainException("\"{$product->name}\" is a bundle. Its stock is tracked on its components.");
                }

                DB::table('product_inventory')->insertOrIgnore([
                    'product_id' => $productId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $inv = ProductInventory::where('product_id', $productId)->lockForUpdate()->firstOrFail();

                $oldQty   = (int) $inv->qty_on_hand;
                $oldAvg   = (float) $inv->avg_cost;
                $oldValue = (float) $inv->inventory_value;

                $variance    = 0.0;
                $costMissing = false;

                if ($qty > 0) {
                    if (! isset($data['unit_cost']) || $data['unit_cost'] === '' || (float) $data['unit_cost'] < 0) {
                        throw new InvalidArgumentException('A unit cost is required for stock coming in.');
                    }

                    $unitCost = (float) $data['unit_cost'];
                    $total    = round($qty * $unitCost, 2);
                    $newQty   = $oldQty + $qty;

                    if ($oldQty < 0) {
                        // Real cost replaces the provisional cost used for the units already sold.
                        $covered  = min($qty, -$oldQty);
                        $variance = round($covered * ($unitCost - $oldAvg), 2);
                        $newAvg   = $unitCost;
                        $newValue = round($newQty * $unitCost, 2);
                    } elseif ($oldQty === 0) {
                        $newAvg   = $unitCost;
                        $newValue = $total;
                    } else {
                        $newValue = round($oldValue + $total, 2);
                        $newAvg   = round($newValue / $newQty, 4);
                    }
                } else {
                    $out = -$qty;

                    $unitCost = isset($data['unit_cost']) && $data['unit_cost'] !== ''
                        ? (float) $data['unit_cost']
                        : $oldAvg;

                    if ($unitCost <= 0) {
                        $unitCost = (float) $inv->fallback_cost;
                    }

                    if ($unitCost <= 0) {
                        $costMissing = true;
                    }

                    $total  = -round($out * $unitCost, 2);
                    $newQty = $oldQty - $out;

                    if ($newQty > 0) {
                        $newValue = round($oldValue + $total, 2);
                        $newAvg   = round($newValue / $newQty, 4);
                    } elseif ($newQty === 0) {
                        $newValue = 0.0;
                        $newAvg   = $oldAvg > 0 ? $oldAvg : $unitCost; // remember the last known cost
                    } else {
                        $newValue = round($newQty * $unitCost, 2);
                        $newAvg   = $unitCost;
                    }
                }

                $movement = InventoryMovement::create([
                    'product_id'     => $productId,
                    'movement_date'  => Carbon::parse($data['movement_date'] ?? now())->toDateString(),
                    'type'           => $type,
                    'quantity'       => $qty,
                    'unit_cost'      => $unitCost,
                    'total_cost'     => $total,
                    'balance_qty'    => $newQty,
                    'balance_value'  => $newValue,
                    'avg_cost_after' => $newAvg,
                    'cost_variance'  => $variance,
                    'cost_missing'   => $costMissing,
                    'reference_type' => $data['reference_type'] ?? null,
                    'reference_id'   => $data['reference_id'] ?? null,
                    'source_key'     => $sourceKey,
                    'notes'          => $data['notes'] ?? null,
                    'created_by'     => $data['created_by'] ?? auth()->id(),
                ]);

                $inv->update([
                    'qty_on_hand'     => $newQty,
                    'avg_cost'        => $newAvg,
                    'inventory_value' => $newValue,
                ]);

                if (abs($variance) >= 0.005) {
                    $this->ledger->post([
                        'entry_type'     => 'cogs',
                        'direction'      => $variance > 0 ? LedgerEntry::OUT : LedgerEntry::IN,
                        'amount'         => abs($variance),
                        'entry_date'     => $movement->movement_date,
                        'product_id'     => $productId,
                        'reference_type' => 'inventory_movement',
                        'reference_id'   => $movement->id,
                        'source_key'     => "inventory_variance:{$movement->id}",
                        'description'    => "Cost correction for {$product->name}: real purchase cost replaced the provisional cost",
                        'created_by'     => $movement->created_by,
                    ]);
                }

                if (! empty($data['sync_storefront']) && config('finance.inventory.sync_storefront_stock')) {
                    $this->syncStorefront($product, $qty);
                }

                return $movement;
            });
        } catch (UniqueConstraintViolationException $e) {
            if ($sourceKey && ($existing = InventoryMovement::where('source_key', $sourceKey)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    /** Stock that existed before you started using the finance module. No ledger entry (nothing was paid now). */
    public function openingStock(int $productId, int $qty, float $unitCost, $date, ?User $by = null): InventoryMovement
    {
        if ($qty <= 0) {
            throw new DomainException('The opening quantity must be greater than zero.');
        }

        if (InventoryMovement::where('product_id', $productId)->exists()) {
            throw new DomainException('This product already has stock history. Use a stock adjustment instead.');
        }

        return $this->record([
            'product_id'    => $productId,
            'type'          => 'opening',
            'quantity'      => $qty,
            'unit_cost'     => $unitCost,
            'movement_date' => $date,
            'source_key'    => "opening:{$productId}",
            'notes'         => 'Opening stock',
            'created_by'    => $by?->id,
        ]);
    }

    /**
     * Manual stock correction. Losses are booked as an expense, gains as a COGS credit,
     * both valued at the current average cost.
     */
    public function adjust(int $productId, int $delta, string $reason, ?string $note, $date, ?User $by = null, ?float $unitCost = null): InventoryMovement
    {
        if ($delta === 0) {
            throw new DomainException('The quantity change cannot be zero.');
        }

        $reasons = config('finance.inventory.adjustment_reasons');

        if (! isset($reasons[$reason])) {
            throw new DomainException('Choose a valid reason.');
        }

        $sign = $reasons[$reason]['sign'];

        if ($sign === 'out' && $delta > 0) {
            throw new DomainException("\"{$reasons[$reason]['label']}\" removes stock. Enter a negative quantity.");
        }

        if ($sign === 'in' && $delta < 0) {
            throw new DomainException("\"{$reasons[$reason]['label']}\" adds stock. Enter a positive quantity.");
        }

        return DB::transaction(function () use ($productId, $delta, $reason, $reasons, $note, $date, $by, $unitCost) {
            $data = [
                'product_id'     => $productId,
                'type'           => 'adjustment',
                'quantity'       => $delta,
                'movement_date'  => $date,
                'notes'          => trim($reasons[$reason]['label'] . ($note ? ": {$note}" : '')),
                'reference_type' => 'stock_adjustment',
                'created_by'     => $by?->id,
            ];

            if ($delta > 0) {
                $inv  = ProductInventory::where('product_id', $productId)->first();
                $cost = $unitCost ?? ($inv ? $inv->effectiveCost() : 0.0);

                if ($cost <= 0) {
                    throw new DomainException('Enter a unit cost for the stock being added.');
                }

                $data['unit_cost'] = $cost;
            }

            $movement = $this->record($data);
            $value    = abs((float) $movement->total_cost);

            // A stock count correction fixes a bookkeeping/counting error — it is not
            // a real economic gain or loss, so it must never touch COGS or Expense
            // (which would distort reported profit). Only the balance-sheet side
            // (inventory qty/value, already updated by record() above) is affected.
            if ($value >= 0.005 && $reason !== 'count_correction') {
                $productName = Product::whereKey($productId)->value('name') ?? "Product #{$productId}";

                if ($delta < 0) {
                    $category = ExpenseCategory::where('slug', config('finance.inventory.write_off_category_slug'))->first();

                    $this->ledger->post([
                        'entry_type'          => 'expense',
                        'direction'           => LedgerEntry::OUT,
                        'amount'              => $value,
                        'entry_date'          => $movement->movement_date,
                        'expense_category_id' => $category?->id,
                        'expense_type'        => 'direct',
                        'product_id'          => $productId,
                        'reference_type'      => 'inventory_movement',
                        'reference_id'        => $movement->id,
                        'source_key'          => "inventory_adjustment:{$movement->id}",
                        'description'         => "Stock loss ({$reasons[$reason]['label']}): {$productName}",
                        'created_by'          => $by?->id,
                    ]);
                } else {
                    $this->ledger->post([
                        'entry_type'     => 'cogs',
                        'direction'      => LedgerEntry::IN,
                        'amount'         => $value,
                        'entry_date'     => $movement->movement_date,
                        'product_id'     => $productId,
                        'reference_type' => 'inventory_movement',
                        'reference_id'   => $movement->id,
                        'source_key'     => "inventory_adjustment:{$movement->id}",
                        'description'    => "Stock gain ({$reasons[$reason]['label']}): {$productName}",
                        'created_by'     => $by?->id,
                    ]);
                }
            }

            return $movement;
        });
    }

    /** Manual cost estimate used while a product has no purchase history. */
    public function setFallbackCost(int $productId, float $cost): ProductInventory
    {
        if ($cost < 0) {
            throw new DomainException('The cost cannot be negative.');
        }

        if (! Product::whereKey($productId)->exists()) {
            throw new DomainException('The product no longer exists.');
        }

        if (ProductBundleItem::where('bundle_product_id', $productId)->exists()) {
            throw new DomainException('A bundle takes its cost from its components.');
        }

        DB::table('product_inventory')->insertOrIgnore([
            'product_id' => $productId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $inv = ProductInventory::where('product_id', $productId)->firstOrFail();
        $inv->update(['fallback_cost' => round($cost, 2)]);

        return $inv;
    }

    /**
     * Replace the component list of a bundle.
     *
     * @param array<int, array{product_id:int|string, quantity:int|string}> $components
     */
    public function saveBundle(int $bundleProductId, array $components): void
    {
        $bundle = Product::find($bundleProductId);

        if (! $bundle) {
            throw new DomainException('The product no longer exists.');
        }

        if (InventoryMovement::where('product_id', $bundleProductId)->exists()) {
            throw new DomainException('This product already has its own stock history, so it cannot become a bundle.');
        }

        if (empty($components)) {
            throw new DomainException('Add at least one component.');
        }

        $clean = [];

        foreach ($components as $row) {
            $componentId = (int) ($row['product_id'] ?? 0);
            $qty         = (int) ($row['quantity'] ?? 0);

            if ($componentId === $bundleProductId) {
                throw new DomainException('A bundle cannot contain itself.');
            }

            if ($qty < 1) {
                throw new DomainException('Every component needs a quantity of at least 1.');
            }

            if (isset($clean[$componentId])) {
                throw new DomainException('Each component can only be listed once. Combine the quantities instead.');
            }

            $clean[$componentId] = $qty;
        }

        $found = Product::whereIn('id', array_keys($clean))->pluck('id')->all();

        if (count($found) !== count($clean)) {
            throw new DomainException('A selected component no longer exists.');
        }

        if (ProductBundleItem::whereIn('bundle_product_id', array_keys($clean))->exists()) {
            throw new DomainException('A component cannot itself be a bundle.');
        }

        if (ProductBundleItem::where('component_product_id', $bundleProductId)->exists()) {
            throw new DomainException('This product is used as a component in another bundle, so it cannot be a bundle itself.');
        }

        DB::transaction(function () use ($bundleProductId, $clean, $bundle) {
            ProductBundleItem::where('bundle_product_id', $bundleProductId)->delete();

            foreach ($clean as $componentId => $qty) {
                ProductBundleItem::create([
                    'bundle_product_id'    => $bundleProductId,
                    'component_product_id' => $componentId,
                    'quantity'             => $qty,
                ]);
            }

            activity('finance')
                ->performedOn($bundle)
                ->causedBy(auth()->user())
                ->withProperties(['components' => $clean])
                ->log('bundle_saved');
        });
    }

    public function removeBundle(int $bundleProductId): void
    {
        DB::transaction(function () use ($bundleProductId) {
            ProductBundleItem::where('bundle_product_id', $bundleProductId)->delete();

            activity('finance')
                ->causedBy(auth()->user())
                ->withProperties(['product_id' => $bundleProductId])
                ->log('bundle_removed');
        });
    }

    protected function syncStorefront(Product $product, int $delta): void
    {
        if (! $product->track_stock) {
            return;
        }

        DB::table('products')->where('id', $product->id)->update([
            'stock_quantity' => DB::raw('GREATEST(0, CAST(stock_quantity AS SIGNED) + ' . (int) $delta . ')'),
        ]);

        Cache::forget("landing_page:{$product->slug}");
    }
}
