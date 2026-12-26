<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Finance\FinancialAccount;
use App\Models\Order;
use App\Models\OrderAdjustment;
use App\Models\OrderAdjustmentItem;
use App\Services\OrderAdjustmentService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Mobile version of App\Livewire\Admin\OrderAdjustments. */
class AdjustmentController extends Controller
{
    public function __construct(private OrderAdjustmentService $service)
    {
    }

    public function index(Request $request, Order $order)
    {
        $user       = $request->user();
        $mayApprove = $this->service->mayApprove($user);
        $options    = fn (array $map) => collect($map)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values();

        $order->load('items');

        return response()->json(['data' => [
            'may_request'   => $this->service->mayRequest($user),
            'may_approve'   => $mayApprove,
            'can_adjust'    => $this->service->canAdjust($order),
            'must_refund'   => $this->service->mustRefund($order),
            'has_courier'   => (bool) $order->courier,
            'types'         => $options(OrderAdjustment::TYPES),
            'stock_actions' => $options(OrderAdjustmentItem::STOCK_ACTIONS),
            'items'         => $order->items->map(fn ($i) => [
                'id'         => $i->id,
                'name'       => $i->product_name . ($i->variant_name ? " ({$i->variant_name})" : ''),
                'quantity'   => (int) $i->quantity,
                'unit_price' => (float) $i->unit_price,
            ])->values(),
            'accounts'      => $mayApprove
                ? FinancialAccount::where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : [],
            'adjustments'   => $order->adjustments()->with(['items', 'requestedBy', 'reviewedBy'])->get()
                ->map(fn ($a) => [
                    'id'               => $a->id,
                    'type_label'       => $a->type_label,
                    'status'           => $a->status,
                    'amount'           => (float) $a->amount,
                    'note'             => $a->note,
                    'requested_by'     => $a->requestedBy?->name ?? 'Unknown',
                    'reviewed_by'      => $a->reviewedBy?->name,
                    'created_at'       => $a->created_at->toIso8601String(),
                    'reject_reason'    => $a->reject_reason,
                    'reverse_reason'   => $a->reverse_reason,
                    'refund_status'    => $a->refund_status,
                    'refund_amount'    => (float) $a->refund_amount,
                    'refund_method'    => $a->refund_method,
                    'refund_reference' => $a->refund_reference,
                    'lines'            => $a->items->map(fn ($l) => "{$l->quantity} × {$l->product_name} · ৳"
                        . number_format((float) $l->amount, 2) . ' · '
                        . (OrderAdjustmentItem::STOCK_ACTIONS[$l->stock_action] ?? $l->stock_action))->values(),
                ])->values(),
        ]]);
    }

    public function store(Request $request, Order $order)
    {
        $data = $request->validate([
            'type'                  => 'required|string',
            'note'                  => 'required|string|max:500',
            'amount'                => 'nullable|numeric|min:0',
            'collected'             => 'nullable|boolean',
            'lines'                 => 'nullable|array|max:100',
            'lines.*.order_item_id' => 'required|integer|distinct',
            'lines.*.quantity'      => 'nullable|integer|min:0',
            'lines.*.amount'        => 'nullable|numeric|min:0',
            'lines.*.stock_action'  => 'nullable|string',
        ]);

        // The service expects lines keyed by order_items.id.
        $data['lines'] = collect($data['lines'] ?? [])->keyBy('order_item_id')->all();

        return $this->attempt($order, function () use ($request, $order, $data) {
            $adjustment = $this->service->request($order, $data, $request->user(), (bool) ($data['collected'] ?? false));

            return $adjustment->isPending() ? 'Sent for super admin approval.' : 'Adjustment applied.';
        });
    }

    public function approve(Request $request, Order $order, OrderAdjustment $adjustment)
    {
        return $this->attempt($order, function () use ($request, $adjustment) {
            $this->service->approve($adjustment, $request->user(), $request->boolean('collected'));

            return 'Adjustment approved.';
        }, $adjustment);
    }

    public function reject(Request $request, Order $order, OrderAdjustment $adjustment)
    {
        return $this->attempt($order, function () use ($request, $adjustment) {
            $this->service->reject($adjustment, $request->user(), (string) $request->input('reason'));

            return 'Adjustment rejected.';
        }, $adjustment);
    }

    public function reverse(Request $request, Order $order, OrderAdjustment $adjustment)
    {
        return $this->attempt($order, function () use ($request, $adjustment) {
            $this->service->reverse($adjustment, $request->user(), (string) $request->input('reason'));

            return 'Adjustment reversed.';
        }, $adjustment);
    }

    public function refund(Request $request, Order $order, OrderAdjustment $adjustment)
    {
        $data = $request->validate([
            'account_id' => 'required|integer',
            'method'     => 'required|string|max:30',
            'reference'  => 'nullable|string|max:100',
        ]);

        return $this->attempt($order, function () use ($request, $adjustment, $data) {
            $this->service->markRefunded(
                $adjustment,
                $request->user(),
                (int) $data['account_id'],
                $data['method'],
                (string) ($data['reference'] ?? '')
            );

            return 'Refund recorded.';
        }, $adjustment);
    }

    private function attempt(Order $order, \Closure $action, ?OrderAdjustment $adjustment = null)
    {
        // A tampered id must not reach another order's adjustment.
        abort_if($adjustment && (int) $adjustment->order_id !== (int) $order->id, 404);

        try {
            return response()->json(['message' => $action()]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Order adjustment failed (API)', ['order' => $order->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Could not save: ' . $e->getMessage()], 422);
        }
    }
}
