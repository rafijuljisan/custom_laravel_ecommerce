<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\IncompleteOrderResource;
use App\Livewire\Admin\Orders;
use App\Models\IncompleteOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Product;
use App\Services\IncompleteCartService;

class IncompleteOrderController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search'   => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $incompleteOrders = IncompleteOrder::with('shippingZone')
            ->notRecovered()
            ->when($validated['search'] ?? null, fn ($q, $search) =>
                $q->where(fn ($q2) =>
                    $q2->where('name', 'like', "%{$search}%")
                       ->orWhere('phone', 'like', "%{$search}%")
                )
            )
            ->latest('last_activity_at')
            ->paginate($validated['per_page'] ?? 15);

        return IncompleteOrderResource::collection($incompleteOrders);
    }

    public function updateCallStatus(Request $request, IncompleteOrder $incompleteOrder)
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Orders::CALL_STATUSES))],
        ]);

        $status = $validated['status'];

        // Nothing to do if the same status is sent again (matches the Livewire component).
        if (($incompleteOrder->call_status ?? 'not_called') === $status) {
            return new IncompleteOrderResource($incompleteOrder->loadMissing('shippingZone'));
        }

        // Only real contact attempts (calls, message sends) bump the counter.
        $isAttempt = (bool) (Orders::CALL_STATUSES[$status]['attempt'] ?? false);

        $incompleteOrder->update([
            'call_status'            => $status,
            'call_status_updated_at' => now(),
            'call_status_updated_by' => $request->user()->id,
            'attempts'               => (int) $incompleteOrder->attempts + ($isAttempt ? 1 : 0),
        ]);

        return new IncompleteOrderResource($incompleteOrder->fresh('shippingZone'));
    }
        public function products(Request $request)
    {
        $validated = $request->validate(['search' => 'nullable|string|max:100']);

        $products = Product::where('is_active', true)
            ->when($validated['search'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->limit(30)
            ->get()
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->effective_price]);

        return response()->json(['data' => $products]);
    }

    public function updateItems(Request $request, IncompleteOrder $incompleteOrder, IncompleteCartService $cart)
    {
        $validated = $request->validate(
            IncompleteCartService::rules('items') + ['cart_version' => 'required|string']
        );

        $saved = $cart->saveCart($incompleteOrder->id, $validated['items'], $validated['cart_version']);

        return new IncompleteOrderResource($saved->fresh('shippingZone'));
    }

    public function updateNote(Request $request, IncompleteOrder $incompleteOrder, IncompleteCartService $cart)
    {
        $validated = $request->validate(['note' => 'nullable|string|max:1000']);

        $saved = $cart->saveNote($incompleteOrder->id, $validated['note'] ?? null);

        return new IncompleteOrderResource($saved->fresh('shippingZone'));
    }

    public function markAbandoned(IncompleteOrder $incompleteOrder)
    {
        $incompleteOrder->update(['status' => 'abandoned']);

        return response()->json(['message' => 'Marked as abandoned.']);
    }

    public function destroy(IncompleteOrder $incompleteOrder)
    {
        $incompleteOrder->delete();

        return response()->json(['message' => 'Incomplete order removed.']);
    }
}
