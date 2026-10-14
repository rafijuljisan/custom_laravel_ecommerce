<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\CourierService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Looks up the customer's Steadfast delivery history (display only) right
 * after an order is created. Failures are recorded on the order and never
 * thrown, so a Steadfast outage can never affect order placement.
 */
class CheckSteadfastCourierHistory implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $orderId)
    {
    }

    public function handle(): void
    {
        $order = Order::find($this->orderId);

        if (! $order || ! $order->customer_phone) {
            return;
        }

        $steadfast = app(CourierService::class)->steadfast();

        if (! $steadfast->isConfigured()) {
            return;
        }

        // Paused after a 401/429 so automatic checks cannot trigger (or extend) Steadfast's lockout.
        if (\Illuminate\Support\Facades\Cache::has('steadfast_history_check_paused')) {
            return;
        }

        try {
            $steadfast->checkAndStore($order);
        } catch (\Throwable $e) {
            // checkAndStore() already saved the error message on the order.
            // 401 = bad or revoked keys, 429 = rate limited or locked out.
            if (in_array($e->getCode(), [401, 429], true)) {
                \Illuminate\Support\Facades\Cache::put('steadfast_history_check_paused', true, now()->addMinutes(60));
                Log::warning('Steadfast history checks paused for 60 minutes (HTTP ' . $e->getCode() . ').');
            }
            Log::warning('Steadfast courier history check failed', [
                'order' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
