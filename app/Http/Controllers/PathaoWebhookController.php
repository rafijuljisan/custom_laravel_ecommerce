<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\PathaoStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PathaoWebhookController extends Controller
{
    public function handle(Request $request, PathaoStatusService $statuses): JsonResponse
    {
        $secret    = trim((string) Setting::get('pathao_webhook_secret', ''));
        $signature = (string) $request->header('X-PATHAO-Signature', '');

        if ($secret === '' || ! hash_equals($secret, $signature)) {
            Log::warning('Pathao webhook: signature mismatch — request rejected.', [
                'event' => $request->input('event'),
            ]);

            return response()->json(['status' => 'error', 'message' => 'Invalid signature.'], 401);
        }

        $event = (string) $request->input('event', '');

        if ($event === 'webhook_integration') {
            return $this->accepted();
        }

        $consignmentId = (string) $request->input('consignment_id', '');

        if ($event === '' || $consignmentId === '') {
            return $this->accepted();
        }

        $order = Order::where('consignment_id', $consignmentId)
            ->where('courier', 'pathao')
            ->first();

        if (! $order) {
            Log::info('Pathao webhook: no matching order for consignment ' . $consignmentId);

            return $this->accepted();
        }

        // Errors are not swallowed: a failed request is logged by Laravel and returns 500.
        $statuses->apply($order, $event, $request->only([
            'collected_amount', 'delivery_fee', 'reason', 'updated_at',
        ]), 'webhook');

        return $this->accepted();
    }

    /** Pathao expects status 202 and this header on every accepted request. */
    private function accepted(): JsonResponse
    {
        return response()
            ->json(['status' => 'success'], 202)
            ->header(
                'X-Pathao-Merchant-Webhook-Integration-Secret',
                (string) config('services.pathao.webhook_integration_secret')
            );
    }
}
