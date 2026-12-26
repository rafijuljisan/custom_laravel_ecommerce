<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourierBookingItem;
use App\Models\Order;
use App\Services\PathaoBookingService;
use App\Services\PathaoBulkBooking;
use App\Services\PathaoRatingService;
use App\Services\PathaoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PathaoController extends Controller
{
    public function __construct(private PathaoService $pathao)
    {
    }

    public function stores()
    {
        return $this->attempt(fn () => $this->pathao->stores());
    }

    public function cities()
    {
        return $this->attempt(fn () => $this->pathao->cities());
    }

    public function zones(int $cityId)
    {
        return $this->attempt(fn () => $this->pathao->zones($cityId));
    }

    public function areas(int $zoneId)
    {
        return $this->attempt(fn () => $this->pathao->areas($zoneId));
    }

    public function price(Request $request, Order $order, PathaoBookingService $booking)
    {
        $options = $request->validate([
            'store_id'      => 'nullable|string|max:100',
            'city_id'       => 'required|integer',
            'zone_id'       => 'required|integer',
            'area_id'       => 'nullable|integer',
            'delivery_type' => 'nullable|in:48,12',
            'item_type'     => 'nullable|in:1,2',
            'weight_grams'  => 'nullable|integer|min:1|max:10000',
        ]);

        return $this->attempt(function () use ($booking, $order, $options) {
            $quote = $booking->price($order->loadMissing('items'), $options);
            $price = $quote['final_price'] ?? $quote['price'] ?? null;

            if (! is_numeric($price)) {
                throw new \RuntimeException('Pathao returned no price.');
            }

            return ['price' => (float) $price];
        });
    }

    public function rating(Order $order, PathaoRatingService $ratings)
    {
        return $this->attempt(function () use ($ratings, $order) {
            $ratings->checkAndStore($order, fresh: true);

            return ['rating' => $order->pathao_rating];
        });
    }

    public function queue(Request $request, PathaoBulkBooking $bulk)
    {
        $validated = $request->validate([
            'ids'      => 'required|array|min:1|max:' . PathaoBulkBooking::MAX_ORDERS,
            'ids.*'    => 'required|integer|distinct',
            'store_id' => 'nullable|string|max:100',
        ]);

        return $this->attempt(fn () => ['batch_id' => $bulk->queue(
            $validated['ids'],
            array_filter(['store_id' => $validated['store_id'] ?? null]),
            $request->user()->id
        )]);
    }

    /** $batchId may be "latest" (the user's last batch from the past day). */
    public function batch(Request $request, string $batchId)
    {
        $userId = $request->user()->id;

        if ($batchId === 'latest') {
            $batchId = (string) CourierBookingItem::where('user_id', $userId)
                ->where('created_at', '>', now()->subDay())
                ->latest('id')
                ->value('batch_id');
        }

        $items = CourierBookingItem::where('batch_id', $batchId)
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return response()->json(['message' => 'No Pathao batch found.'], 404);
        }

        $pending = $items->whereIn('status', CourierBookingItem::ACTIVE);

        return response()->json(['data' => [
            'batch_id' => $batchId,
            'total'    => $items->count(),
            'done'     => $items->count() - $pending->count(),
            'booked'   => $items->where('status', CourierBookingItem::BOOKED)->count(),
            'failed'   => $items->where('status', CourierBookingItem::FAILED)->count(),
            'running'  => $pending->isNotEmpty(),
            'stalled'  => $pending->isNotEmpty() && $items->max('updated_at')->lt(now()->subMinutes(3)),
            'items'    => $items->map(fn ($i) => [
                'order_number' => $i->order_number,
                'status'       => $i->status,
                'message'      => $i->message,
            ])->values(),
        ]]);
    }

    public function retry(Request $request, string $batchId, PathaoBulkBooking $bulk)
    {
        $failed = CourierBookingItem::where('batch_id', $batchId)
            ->where('user_id', $request->user()->id)
            ->where('status', CourierBookingItem::FAILED)
            ->get();

        if ($failed->isEmpty()) {
            return response()->json(['message' => 'There is nothing to retry.'], 422);
        }

        return $this->attempt(fn () => ['batch_id' => $bulk->queue(
            $failed->pluck('order_id')->all(),
            $failed->first()->options ?? [],
            $request->user()->id
        )]);
    }

    private function attempt(\Closure $action)
    {
        try {
            return response()->json(['data' => $action()]);
        } catch (\Throwable $e) {
            Log::warning('Pathao API action failed', ['error' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
