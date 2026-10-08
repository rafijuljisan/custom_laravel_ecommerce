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

        try {
            $steadfast->checkAndStore($order);
        } catch (\Throwable $e) {
            // checkAndStore() already saved the error message on the order.
            Log::warning('Steadfast courier history check failed', [
                'order' => $this->orderId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
