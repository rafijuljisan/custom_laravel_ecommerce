<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\PathaoRatingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CheckPathaoCustomerRating implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $orderId)
    {
    }

    public function handle(PathaoRatingService $ratings): void
    {
        $order = Order::find($this->orderId);

        if (! $order || ! $order->customer_phone || ! $ratings->isConfigured() || $ratings->isPaused()) {
            return;
        }

        try {
            $ratings->checkAndStore($order);
        } catch (\Throwable $e) {
            Log::warning('Pathao rating check failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
        }
    }
}
