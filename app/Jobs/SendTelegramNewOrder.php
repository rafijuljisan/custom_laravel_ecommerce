<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderCourierCheckService;
use App\Services\TelegramOrderMessage;
use App\Services\TelegramService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendTelegramNewOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 90;

    public array $backoff = [30, 120];

    public function __construct(public int $orderId)
    {
    }

    public function handle(TelegramService $telegram, TelegramOrderMessage $message): void
    {
        $order = Order::find($this->orderId);

        if (! $order || ! $telegram->isEnabled()) {
            return;
        }

        $sentKey = "telegram_order_sent_{$order->id}";

        if (Cache::has($sentKey)) {
            return;
        }

        $this->loadCourierHistory($order);

        $order = $order->fresh();

        $telegram->request('sendMessage', [
            'chat_id'      => $telegram->chatId(),
            'text'         => mb_substr($message->text($order), 0, 4096),
            'reply_markup' => json_encode($message->keyboard($order)),
        ]);

        Cache::put($sentKey, true, now()->addDays(7));
    }

    /** A courier outage must never stop the alert. */
    private function loadCourierHistory(Order $order): void
    {
        if (! empty($order->fraud_data) || Cache::has('steadfast_history_check_paused')) {
            return;
        }

        $wasFraud = $order->fraud_status === 'fraud';

        try {
            app(OrderCourierCheckService::class)->run($order);

            if ($wasFraud) {
                $order->update(['fraud_status' => 'fraud']);
            }
        } catch (\Throwable $e) {
            Log::warning('Telegram courier history unavailable: ' . $e->getMessage(), ['order' => $order->id]);
        }
    }
}
