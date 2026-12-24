<?php

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Courier Note modal on the orders table. The host needs $selectedOrders and clearSelection(). */
trait HandlesBulkCourierNote
{
    public bool $showCourierNoteModal = false;
    public string $courierNoteTab = 'orders';
    public string $bulkNoteText = '';
    public string $ruleNoteText = '';
    public array $ruleProductIds = [];
    public string $ruleProductSearch = '';

    public function openCourierNoteModal(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->closeCourierNoteModal();
        $this->courierNoteTab       = empty($this->selectedOrders) ? 'rules' : 'orders';
        $this->showCourierNoteModal = true;
    }

    public function closeCourierNoteModal(): void
    {
        $this->reset([
            'showCourierNoteModal', 'courierNoteTab', 'bulkNoteText',
            'ruleNoteText', 'ruleProductIds', 'ruleProductSearch',
        ]);
        $this->resetValidation();
    }

    public function applyBulkCourierNote(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->bulkNoteText = trim($this->bulkNoteText);

        $this->validate(['bulkNoteText' => 'required|string|max:200'], [], ['bulkNoteText' => 'courier note']);

        if (empty($this->selectedOrders)) {
            $this->addError('bulkNoteText', 'Select at least one order first.');
            return;
        }

        $updated = 0;
        $skipped = [];

        foreach (Order::whereIn('id', $this->selectedOrders)->pluck('id') as $id) {
            try {
                $reason = DB::transaction(function () use ($id) {
                    // Row lock: the order cannot change while we read and write the note.
                    $order = Order::lockForUpdate()->findOrFail($id);
                    $label = '#' . ($order->order_number ?? $order->id);

                    if ($order->courier) {
                        return "{$label} (already booked)";
                    }

                    if (! in_array($order->status, ['pending', 'scheduled', 'on_hold', 'processing'], true)) {
                        return "{$label} ({$order->status_label})";
                    }

                    $merged = Order::mergeCourierNotes($order->notes, $this->bulkNoteText);

                    if ($merged === Order::mergeCourierNotes($order->notes)) {
                        return "{$label} (already has this note)";
                    }

                    if (mb_strlen($merged) > Order::COURIER_NOTE_MAX) {
                        return "{$label} (note would be too long)";
                    }

                    $order->update(['notes' => $merged]);

                    return null;
                });
            } catch (\Throwable $e) {
                Log::error('Bulk courier note failed', ['order' => $id, 'error' => $e->getMessage()]);
                $reason = "order ID {$id} (failed to save)";
            }

            if ($reason === null) {
                $updated++;
            } else {
                $skipped[] = $reason;
            }
        }

        $this->closeCourierNoteModal();
        $this->clearSelection();

        if ($updated > 0) {
            session()->flash('success', "Courier note added to {$updated} order(s).");
        }

        if (! empty($skipped)) {
            session()->flash('error', count($skipped) . ' order(s) skipped: ' . implode(', ', $skipped));
        }
    }

    public function selectRuleProductsFromOrders(): void
    {
        $this->ruleProductIds = OrderItem::whereIn('order_id', $this->selectedOrders)
            ->whereNotNull('product_id')
            ->distinct()
            ->pluck('product_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function saveProductCourierNote(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->ruleNoteText = trim($this->ruleNoteText);

        $this->validate([
            'ruleProductIds'   => 'required|array|min:1',
            'ruleProductIds.*' => 'integer|exists:products,id',
            'ruleNoteText'     => 'required|string|max:200',
        ], [
            'ruleProductIds.required' => 'Select at least one product.',
        ], [
            'ruleNoteText' => 'courier note',
        ]);

        $count = Product::whereIn('id', $this->ruleProductIds)->update(['courier_note' => $this->ruleNoteText]);

        $this->reset(['ruleNoteText', 'ruleProductIds', 'ruleProductSearch']);

        session()->flash('success', "Courier note rule saved for {$count} product(s).");
    }

    public function removeProductCourierNote(int $productId): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        Product::whereKey($productId)->update(['courier_note' => null]);

        session()->flash('success', 'Courier note rule removed.');
    }

    public function getRuleProductOptionsProperty()
    {
        $selected = array_filter(array_map('intval', $this->ruleProductIds));
        $term     = trim($this->ruleProductSearch);

        $chosen = Product::whereIn('id', $selected)->orderBy('name')->get(['id', 'name']);

        $others = Product::whereNotIn('id', $selected)
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->limit(30)
            ->get(['id', 'name']);

        return $chosen->concat($others);
    }

    public function getProductCourierRulesProperty()
    {
        return Product::whereNotNull('courier_note')
            ->where('courier_note', '!=', '')
            ->orderBy('name')
            ->get(['id', 'name', 'courier_note']);
    }
}
