<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Mobile version of App\Livewire\Concerns\HandlesBulkCourierNote. */
class CourierNoteController extends Controller
{
    public function bulk(Request $request)
    {
        $validated = $request->validate([
            'ids'   => 'required|array|min:1|max:100',
            'ids.*' => 'required|integer|distinct',
            'note'  => 'required|string|max:200',
        ]);

        $note    = trim($validated['note']);
        $ids     = Order::whereIn('id', $validated['ids'])->pluck('id');
        $done    = 0;
        $skipped = [];

        if (($missing = count($validated['ids']) - $ids->count()) > 0) {
            $skipped[] = "{$missing} order(s) not found";
        }

        foreach ($ids as $id) {
            try {
                $reason = DB::transaction(function () use ($id, $note) {
                    $order = Order::lockForUpdate()->findOrFail($id);
                    $label = '#' . ($order->order_number ?? $order->id);

                    if ($order->courier) {
                        return "{$label} (already booked)";
                    }

                    if (! in_array($order->status, ['pending', 'scheduled', 'on_hold', 'processing'], true)) {
                        return "{$label} ({$order->status_label})";
                    }

                    $merged = Order::mergeCourierNotes($order->notes, $note);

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
                Log::error('Bulk courier note failed (API)', ['order' => $id, 'error' => $e->getMessage()]);
                $reason = "order ID {$id} (failed to save)";
            }

            $reason === null ? $done++ : $skipped[] = $reason;
        }

        return response()->json([
            'message' => "{$done} order(s) updated.",
            'data'    => ['done' => $done, 'skipped' => $skipped],
        ]);
    }

    public function rules(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'ids'    => 'nullable|array|max:100',
            'ids.*'  => 'integer',
        ]);

        $term = trim((string) ($validated['search'] ?? ''));
        $ids  = $validated['ids'] ?? [];

        $present = fn ($products) => $products->map(fn ($p) => [
            'id'   => $p->id,
            'name' => $p->name,
            'note' => (string) $p->courier_note,
        ])->values();

        $columns = ['id', 'name', 'courier_note'];

        return response()->json(['data' => [
            'products' => $present(
                Product::when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
                    ->orderBy('name')->limit(30)->get($columns)
            ),
            'rules' => $present(
                Product::whereNotNull('courier_note')->where('courier_note', '!=', '')
                    ->orderBy('name')->get($columns)
            ),
            'order_products' => $ids === [] ? [] : $present(
                Product::whereIn('id', OrderItem::whereIn('order_id', $ids)->whereNotNull('product_id')->select('product_id'))
                    ->orderBy('name')->get($columns)
            ),
        ]]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_ids'   => 'required|array|min:1|max:200',
            'product_ids.*' => 'integer|exists:products,id',
            'note'          => 'required|string|max:200',
        ]);

        $count = Product::whereIn('id', $validated['product_ids'])
            ->update(['courier_note' => trim($validated['note'])]);

        return response()->json(['message' => "Courier note rule saved for {$count} product(s)."]);
    }

    public function destroy(int $productId)
    {
        Product::whereKey($productId)->update(['courier_note' => null]);

        return response()->json(['message' => 'Courier note rule removed.']);
    }
}
