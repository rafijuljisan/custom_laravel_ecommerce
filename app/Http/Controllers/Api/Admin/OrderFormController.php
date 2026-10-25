<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminOrderPayloadRequest;
use App\Http\Resources\Admin\OrderResource;
use App\Models\IncompleteOrder;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\AdminOrderCreationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Backs the mobile "Confirm incomplete order" and "Create order" form.
 */
class OrderFormController extends Controller
{
    private const DETAIL_RELATIONS = [
        'items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user',
    ];

    public function __construct(private AdminOrderCreationService $orders)
    {
    }

    /** Zones + payment methods for the form. */
    public function options()
    {
        $zones = ShippingZone::active()->get();

        return response()->json([
            'data' => [
                'zones' => $zones->map(fn ($z) => [
                    'id'            => $z->id,
                    'name'          => $z->name,
                    'base_charge'   => (float) $z->base_charge,
                    'per_kg_charge' => (float) $z->per_kg_charge,
                    'free_above'    => $z->free_above !== null ? (float) $z->free_above : null,
                ])->values(),
                'default_zone_id' => $zones->first()?->id,
                'payment_methods' => [
                    ['key' => 'cod',   'label' => 'Cash on Delivery'],
                    ['key' => 'bkash', 'label' => 'bKash'],
                    ['key' => 'nagad', 'label' => 'Nagad'],
                    ['key' => 'card',  'label' => 'Card'],
                ],
            ],
        ]);
    }

    /** Active product search for the "Add product" picker (max 30 results). */
    public function products(Request $request)
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $term = trim((string) ($validated['q'] ?? ''));

        $products = Product::where('is_active', true)
            ->when($term !== '', fn ($q) => $q->where('name', 'like', '%' . $term . '%'))
            ->orderBy('name')
            ->limit(30)
            ->get();

        return response()->json([
            'data' => $products->map(fn ($p) => [
                'id'               => $p->id,
                'name'             => $p->name,
                'price'            => (float) $p->effective_price,
                'is_free_shipping' => (bool) $p->is_free_shipping,
                'image_url'        => $p->primary_image_url,
            ])->values(),
        ]);
    }

    /** Server-side shipping quote, so the app never duplicates the pricing rules. */
    public function shippingQuote(Request $request)
    {
        $validated = $request->validate([
            'zone_id'            => 'required|integer|exists:shipping_zones,id',
            'items'              => 'required|array|min:1|max:100',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.price'      => 'required|numeric|min:0|max:9999999',
            'items.*.quantity'   => 'required|integer|min:1|max:100',
        ]);

        return response()->json([
            'data' => [
                'shipping_cost' => $this->orders->quoteShipping((int) $validated['zone_id'], $validated['items']),
            ],
        ]);
    }

    /** Manual order (no incomplete order behind it). */
    public function store(AdminOrderPayloadRequest $request)
    {
        return $this->createOrder($request, null);
    }

    /** Confirm an incomplete order by phone -> real order. */
    public function confirmIncomplete(AdminOrderPayloadRequest $request, IncompleteOrder $incompleteOrder)
    {
        return $this->createOrder($request, $incompleteOrder);
    }

    private function createOrder(AdminOrderPayloadRequest $request, ?IncompleteOrder $incomplete)
    {
        try {
            $result = $this->orders->create($request->validated(), $incomplete, $request->user());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            Log::error('Admin order creation failed (API)', [
                'incomplete_id' => $incomplete?->id,
                'error'         => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Could not create the order: ' . $e->getMessage()], 422);
        }

        return (new OrderResource($result['order']->fresh(self::DETAIL_RELATIONS)))
            ->additional(['meta' => [
                'message'       => $result['message'],
                'warnings'      => $result['warnings'],
                'purchase_sent' => $result['purchase_sent'],
            ]])
            ->response()
            ->setStatusCode(201);
    }
}
