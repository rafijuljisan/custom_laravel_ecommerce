<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\SteadfastPickupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PickupController extends Controller
{
    public function __construct(private SteadfastPickupService $pickups)
    {
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->payload($request)]);
    }

    public function requestPickup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => 'nullable|integer|min:1|max:9999',
            'note'     => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->pickups->request(
                $validated['quantity'] ?? null,
                $validated['note'] ?? null,
                $request->user()->id
            );
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Steadfast pickup request failed (API)', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Pickup request failed: ' . $e->getMessage()], 502);
        }

        return response()->json([
            'message' => $result['already_pending']
                ? 'A pickup request is already pending for this address. A rider is on the way.'
                : 'Pickup requested. A rider will usually arrive within 24 hours.',
            'data'    => $this->payload($request),
            'meta'    => ['already_pending' => $result['already_pending']],
        ], 201);
    }

    /** @return array<string, mixed> */
    private function payload(Request $request): array
    {
        $overview = $this->pickups->overview();

        return $overview + [
            'can_request' => (bool) $request->user()->can('orders.edit'),
            'configured'  => $this->pickups->isConfigured(),
            'prefill_qty' => $overview['waiting'] > 0 ? $overview['waiting'] : null,
            'summary'     => $this->pickups->summary(),
        ];
    }
}
