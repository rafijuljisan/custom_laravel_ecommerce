<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\AddressAiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class SuggestOrderAddress implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 75;

    public function __construct(public int $orderId)
    {
    }

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(AddressAiService $service): void
    {
        $order = Order::find($this->orderId);

        if (! $order || $order->address_ai_status !== 'queued') {
            return;
        }

        if (! $service->enabled() || $order->courier) {
            Order::whereKey($order->id)->update(['address_ai_status' => null]);

            return;
        }

        $data = $service->suggest($order);

        Order::whereKey($order->id)->where('address_ai_status', 'queued')->update([
            'address_ai_status' => 'ready',
            'address_ai_data'   => json_encode($data, JSON_UNESCAPED_UNICODE),
            'address_ai_at'     => now(),
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Order::whereKey($this->orderId)->where('address_ai_status', 'queued')->update([
            'address_ai_status' => 'failed',
            'address_ai_data'   => json_encode(['error' => Str::limit($e->getMessage(), 200)]),
            'address_ai_at'     => now(),
        ]);
    }
}
