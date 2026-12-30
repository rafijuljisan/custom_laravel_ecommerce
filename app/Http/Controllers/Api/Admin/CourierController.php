<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\OrderResource;
use App\Models\Order;
use App\Services\CourierBookingService;
use App\Services\SteadfastOneClickService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    private const ORDER_RELATIONS = [
        'items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'internalNotes.user',
    ];

    public function __construct(private CourierBookingService $courier)
    {
    }

    /** One call that powers the whole booking screen. */
    public function options(Order $order): JsonResponse
    {
        return response()->json(['data' => $this->courier->options($order)]);
    }

    public function book(Request $request, Order $order)
    {
        $validated = $request->validate([
            'courier' => ['required', Rule::in(CourierBookingService::SUPPORTED_COURIERS)],

            // Steadfast
            'district_name' => 'required_if:courier,steadfast|nullable|string|max:100',
            'thana_name'    => 'required_if:courier,steadfast|nullable|string|max:100',

            // Carrybee
            'city_id'       => 'required_if:courier,carrybee|nullable|integer',
            'zone_id'       => 'required_if:courier,carrybee|nullable|integer',
            'area_id'       => 'nullable|integer',
            'delivery_type' => ['nullable', Rule::in($request->input('courier') === 'pathao' ? [48, 12] : [1, 2])],
            // Pathao
            'item_type'           => ['nullable', Rule::in([1, 2])],
            'special_instruction' => 'nullable|string|max:200',
            'courier_note'        => 'nullable|string|max:' . Order::COURIER_NOTE_MAX,
            'store_id'      => 'nullable|string|max:100',
            'weight_grams'  => 'nullable|integer|min:' . CourierBookingService::CARRYBEE_MIN_GRAMS
                . '|max:' . CourierBookingService::CARRYBEE_MAX_GRAMS,
        ]);

        $booked = $this->courier->book($order, $validated);

        return (new OrderResource($booked->fresh(self::ORDER_RELATIONS)))
            ->additional(['message' => ucfirst($booked->courier) . ' booked. Tracking: ' . $booked->tracking_number]);
    }

    /** Books with the matched district and thana. The token is what staff saw on the button. */
    public function oneClick(Request $request, Order $order, SteadfastOneClickService $oneClick): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string|max:32',
        ]);

        $booked = $oneClick->book($order, $validated['token'], 'mobile app one-click');

        return response()->json([
            'message' => 'Steadfast booked. Tracking: ' . $booked->tracking_number,
        ]);
    }

    public function sync(Order $order)
    {
        $result = $this->courier->sync($order);

        return (new OrderResource($result['order']->fresh(self::ORDER_RELATIONS)))
            ->additional([
                'message' => 'Courier status synced: ' . $result['courier_status'],
                'meta'    => ['order_status_changed_to' => $result['order_status_changed_to']],
            ]);
    }

    /** District / thana list for the bulk dispatch sheet. */
    public function steadfastLocations(): JsonResponse
    {
        $locations = $this->courier->steadfastLocations();

        return response()->json(['data' => [
            'using_fallback' => $locations['using_fallback'],
            'districts'      => collect($locations['grouped'])
                ->map(fn ($thanas, $district) => ['name' => $district, 'thanas' => array_values($thanas)])
                ->values()
                ->all(),
        ]]);
    }
    // ---- Carrybee cascading pickers (lazy) ---------------------------------

    public function carrybeeCities(): JsonResponse
    {
        return response()->json(['data' => $this->courier->carrybeeCities()]);
    }

    public function carrybeeZones(int $cityId): JsonResponse
    {
        return response()->json(['data' => $this->courier->carrybeeZones($cityId)]);
    }

    public function carrybeeAreas(int $cityId, int $zoneId): JsonResponse
    {
        return response()->json(['data' => $this->courier->carrybeeAreas($cityId, $zoneId)]);
    }
}
