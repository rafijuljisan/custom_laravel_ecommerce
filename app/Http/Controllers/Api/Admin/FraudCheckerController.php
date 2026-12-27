<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\OrderResource;
use App\Models\FraudList;
use App\Models\Order;
use App\Services\CourierLookupService;
use App\Services\OrderCourierCheckService;
use App\Support\CourierReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FraudCheckerController extends Controller
{
    public function search(Request $request, CourierLookupService $lookup)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:20',
            'fresh' => 'nullable|boolean',
        ]);

        $phone = $lookup->normalizeInput($validated['phone']);
        $fresh = (bool) ($validated['fresh'] ?? false);

        if ($phone === null) {
            return response()->json(['message' => 'Enter a valid 11-digit mobile number, e.g. 01712345678.'], 422);
        }

        if ($wait = $lookup->retryAfter($request->user()->id, $phone, $fresh)) {
            return response()->json(['message' => "Too many checks. Try again in {$wait} seconds."], 429);
        }

        try {
            set_time_limit(90);
            $result = $lookup->lookup($phone, $fresh);
        } catch (\Throwable $e) {
            Log::error('Fraud checker lookup failed (API)', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not complete the check. Please try again.'], 500);
        }

        $report = CourierReport::build(
            $result['fraud'],
            $result['steadfast'],
            $result['pathao_rating'],
            $result['errors']
        );

        $listed = FraudList::where('type', 'phone')->where('value', $phone)->first();
        $shop   = $request->user()->can('orders.view') ? $lookup->shopHistory($phone) : null;

        return response()->json(['data' => [
            'phone'      => $phone,
            'checked_at' => $result['checked_at'],
            'report'     => CourierReport::toApi($report),
            'listed'     => $listed ? ['type' => $listed->list_type, 'reason' => $listed->reason] : null,
            'shop'       => $shop ? [
                'counts' => $shop['counts'],
                'orders' => $shop['orders']->map(fn (Order $o) => [
                    'id'           => $o->id,
                    'order_number' => $o->order_number ?? (string) $o->id,
                    'status_label' => $o->status_label,
                    'total'        => (float) $o->total,
                    'created_at'   => $o->created_at->toIso8601String(),
                    'reason'       => $o->customer_name,
                ])->values(),
            ] : null,
        ]]);
    }

    public function checkOrder(Order $order, OrderCourierCheckService $service)
    {
        try {
            set_time_limit(90);
            $failed = $service->run($order);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $fresh = $order->fresh([
            'items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user',
        ]);

        return (new OrderResource($fresh))->additional([
            'message' => $failed === []
                ? 'Courier report updated.'
                : 'These checks failed: ' . implode(', ', $failed) . '. Other results were updated.',
        ]);
    }
}
