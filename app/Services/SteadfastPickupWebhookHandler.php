<?php

namespace App\Services;

use App\Models\SteadfastPickupRequest;
use Illuminate\Support\Facades\Log;

class SteadfastPickupWebhookHandler
{
    /**
     * Handles a verified "pickup_request" webhook event.
     * Signature check and Idempotency-Key handling stay in your existing controller.
     *
     * @param array<string, mixed> $event
     */
    public static function handle(array $event): void
    {
        $record = SteadfastPickupRequest::upsertFromSteadfast($event, [
            'webhook_received_at' => now(),
            'payload'             => $event,
        ]);

        if (! $record) {
            Log::warning('Steadfast pickup_request webhook without pickup_request_id', ['event' => $event]);
        }
    }
}
