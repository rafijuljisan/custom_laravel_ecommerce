<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\IncompleteOrderResource;
use App\Livewire\Admin\Orders;
use App\Models\IncompleteOrder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

        $incompleteOrder->update([
            'call_status'            => $validated['status'],
            'call_status_updated_at' => now(),
            'call_status_updated_by' => $request->user()->id,
            'attempts'               => $validated['status'] === 'not_called'
                ? $incompleteOrder->attempts
                : $incompleteOrder->attempts + 1,
        ]);

        return new IncompleteOrderResource($incompleteOrder->fresh('shippingZone'));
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
