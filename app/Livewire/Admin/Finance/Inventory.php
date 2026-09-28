<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\ProductInventory;
use App\Models\Product;
use App\Services\Finance\InventoryService;
use DomainException;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Inventory')]
class Inventory extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public string $search = '';
    public string $filter = '';

    public string $modal    = ''; // opening | adjust | fallback | bundle
    public ?int   $activeId = null;

    // Opening stock
    public string  $o_qty  = '';
    public string  $o_cost = '';
    public ?string $o_date = null;

    // Adjustment
    public string  $a_delta  = '';
    public string  $a_reason = 'damaged';
    public string  $a_note   = '';
    public string  $a_cost   = '';
    public ?string $a_date   = null;

    // Fallback cost
    public string $f_cost = '';

    // Bundle
    public array $bundleLines = [];

    public function mount(): void
    {
        $this->authorizeFinance('finance_inventory.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'filter'], true)) {
            $this->resetPage();
        }
    }

    // ── Modals ────────────────────────────────────────────────

    public function openOpening(int $id): void
    {
        $this->authorizeFinance('finance_inventory.adjust');

        $this->closeModal();
        $product        = Product::findOrFail($id);
        $this->activeId = $product->id;
        $this->o_qty    = (string) max(0, (int) $product->stock_quantity);
        $this->o_date   = now()->toDateString();
        $this->modal    = 'opening';
    }

    public function openAdjust(int $id): void
    {
        $this->authorizeFinance('finance_inventory.adjust');

        $this->closeModal();
        $this->activeId = Product::findOrFail($id)->id;
        $this->a_date   = now()->toDateString();
        $this->modal    = 'adjust';
    }

    public function openFallback(int $id): void
    {
        $this->authorizeFinance('finance_inventory.adjust');
        $this->authorizeFinance('finance_sensitive.view_cost');

        $this->closeModal();
        $this->activeId = Product::findOrFail($id)->id;
        $this->f_cost   = (string) (ProductInventory::where('product_id', $id)->value('fallback_cost') ?? 0);
        $this->modal    = 'fallback';
    }

    public function openBundle(int $id): void
    {
        $this->authorizeFinance('finance_inventory.manage_bundles');

        $this->closeModal();
        $this->activeId = Product::findOrFail($id)->id;

        $existing = ProductBundleItem::where('bundle_product_id', $id)->get();

        $this->bundleLines = $existing->isNotEmpty()
            ? $existing->map(fn ($i) => ['product_id' => (string) $i->component_product_id, 'quantity' => (string) $i->quantity])->all()
            : [['product_id' => '', 'quantity' => '2']];

        $this->modal = 'bundle';
    }

    public function closeModal(): void
    {
        $this->reset([
            'modal', 'activeId', 'o_qty', 'o_cost', 'o_date', 'a_delta', 'a_reason', 'a_note',
            'a_cost', 'a_date', 'f_cost', 'bundleLines',
        ]);
        $this->resetValidation();
    }

    // ── Actions ───────────────────────────────────────────────

    public function saveOpening(InventoryService $service): void
    {
        $this->authorizeFinance('finance_inventory.adjust');

        $this->validate([
            'o_qty'  => ['required', 'integer', 'min:1', 'max:10000000'],
            'o_cost' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'o_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        try {
            $service->openingStock($this->activeId, (int) $this->o_qty, (float) $this->o_cost, $this->o_date, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('modal', $e->getMessage());
            return;
        }

        $this->closeModal();
        session()->flash('success', 'Opening stock recorded.');
    }

    public function saveAdjust(InventoryService $service): void
    {
        $this->authorizeFinance('finance_inventory.adjust');

        $this->validate([
            'a_delta'  => ['required', 'integer', 'not_in:0', 'between:-10000000,10000000'],
            'a_reason' => ['required', Rule::in(array_keys(config('finance.inventory.adjustment_reasons')))],
            'a_note'   => ['nullable', 'string', 'max:300'],
            'a_cost'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'a_date'   => ['required', 'date', 'before_or_equal:today'],
        ]);

        try {
            $service->adjust(
                $this->activeId,
                (int) $this->a_delta,
                $this->a_reason,
                trim($this->a_note) ?: null,
                $this->a_date,
                auth()->user(),
                $this->a_cost !== '' ? (float) $this->a_cost : null
            );
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('modal', $e->getMessage());
            return;
        }

        $this->closeModal();
        session()->flash('success', 'Stock adjusted. Any loss or gain was posted to the ledger.');
    }

    public function saveFallback(InventoryService $service): void
    {
        $this->authorizeFinance('finance_inventory.adjust');
        $this->authorizeFinance('finance_sensitive.view_cost');

        $this->validate(['f_cost' => ['required', 'numeric', 'min:0', 'max:99999999']]);

        try {
            $service->setFallbackCost($this->activeId, (float) $this->f_cost);
        } catch (DomainException $e) {
            $this->addError('modal', $e->getMessage());
            return;
        }

        $this->closeModal();
        session()->flash('success', 'Estimated cost saved.');
    }

    public function addBundleLine(): void
    {
        $this->bundleLines[] = ['product_id' => '', 'quantity' => '1'];
    }

    public function removeBundleLine(int $index): void
    {
        unset($this->bundleLines[$index]);
        $this->bundleLines = array_values($this->bundleLines);

        if (empty($this->bundleLines)) {
            $this->bundleLines = [['product_id' => '', 'quantity' => '1']];
        }
    }

    public function saveBundle(InventoryService $service): void
    {
        $this->authorizeFinance('finance_inventory.manage_bundles');

        $this->validate([
            'bundleLines'              => ['required', 'array', 'min:1', 'max:20'],
            'bundleLines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'bundleLines.*.quantity'   => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'bundleLines.*.product_id.required' => 'Select a component on every line.',
        ]);

        try {
            $service->saveBundle($this->activeId, $this->bundleLines);
        } catch (DomainException $e) {
            $this->addError('modal', $e->getMessage());
            return;
        }

        $this->closeModal();
        session()->flash('success', 'Bundle saved.');
    }

    public function removeBundle(int $id, InventoryService $service): void
    {
        $this->authorizeFinance('finance_inventory.manage_bundles');

        $service->removeBundle($id);
        session()->flash('success', 'Bundle removed. The product is a normal stocked item again.');
    }

    // ── Render ────────────────────────────────────────────────

    public function render()
    {
        $canCost = auth()->user()->can('finance_sensitive.view_cost');

        $products = Product::query()
            ->when($this->search !== '', function ($q) {
                $q->where('name', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $this->search) . '%');
            })
            ->when($this->filter === 'negative', fn ($q) => $q->whereIn('id', ProductInventory::where('qty_on_hand', '<', 0)->select('product_id')))
            ->when($this->filter === 'bundles', fn ($q) => $q->whereIn('id', ProductBundleItem::select('bundle_product_id')))
            ->when($this->filter === 'no_cost', fn ($q) => $q
                ->whereNotIn('id', ProductBundleItem::select('bundle_product_id'))
                ->whereNotIn('id', ProductInventory::where(fn ($w) => $w->where('avg_cost', '>', 0)->orWhere('fallback_cost', '>', 0))->select('product_id')))
            ->orderBy('name')
            ->paginate($this->perPage, ['id', 'name', 'stock_quantity', 'track_stock', 'status']);

        $ids         = $products->getCollection()->pluck('id');
        $inv         = ProductInventory::whereIn('product_id', $ids)->get()->keyBy('product_id');
        $bundleItems = ProductBundleItem::whereIn('bundle_product_id', $ids)->get()->groupBy('bundle_product_id');
        $compIds     = $bundleItems->flatten()->pluck('component_product_id')->unique();
        $compInv     = ProductInventory::whereIn('product_id', $compIds)->get()->keyBy('product_id');
        $compNames   = Product::whereIn('id', $compIds)->pluck('name', 'id');

        $rows = $products->getCollection()->map(function ($p) use ($inv, $bundleItems, $compInv, $compNames) {
            if ($bundleItems->has($p->id)) {
                $cost      = 0.0;
                $available = null;
                $parts     = [];

                foreach ($bundleItems[$p->id] as $item) {
                    $ci   = $compInv->get($item->component_product_id);
                    $cost += ($ci ? $ci->effectiveCost() : 0.0) * $item->quantity;

                    $can       = intdiv(max(0, (int) ($ci?->qty_on_hand ?? 0)), max(1, $item->quantity));
                    $available = $available === null ? $can : min($available, $can);
                    $parts[]   = $item->quantity . ' × ' . ($compNames[$item->component_product_id] ?? 'Deleted product');
                }

                return [
                    'product' => $p, 'is_bundle' => true, 'parts' => $parts,
                    'qty' => (int) $available, 'avg' => round($cost, 2), 'value' => null, 'fallback' => null,
                    'storefront' => (int) $p->stock_quantity, 'mismatch' => false, 'has_cost' => $cost > 0,
                ];
            }

            $row = $inv->get($p->id);
            $qty = (int) ($row?->qty_on_hand ?? 0);

            return [
                'product' => $p, 'is_bundle' => false, 'parts' => [],
                'qty' => $qty,
                'avg' => (float) ($row?->avg_cost ?? 0),
                'value' => (float) ($row?->inventory_value ?? 0),
                'fallback' => (float) ($row?->fallback_cost ?? 0),
                'storefront' => (int) $p->stock_quantity,
                'mismatch' => $row && $p->track_stock && max(0, $qty) !== (int) $p->stock_quantity,
                'has_cost' => $row && $row->effectiveCost() > 0,
            ];
        });

        $active = $this->activeId ? Product::find($this->activeId) : null;

        return view('livewire.admin.finance.inventory', [
            'products'      => $products,
            'rows'          => $rows,
            'canCost'       => $canCost,
            'active'        => $active,
            'activeInv'     => $this->activeId ? ProductInventory::where('product_id', $this->activeId)->first() : null,
            'bundleOptions' => $this->modal === 'bundle'
                ? Product::where('id', '!=', $this->activeId)
                    ->whereNotIn('id', ProductBundleItem::select('bundle_product_id'))
                    ->orderBy('name')->get(['id', 'name'])
                : collect(),
            'reasons'       => config('finance.inventory.adjustment_reasons'),
            'symbol'        => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
