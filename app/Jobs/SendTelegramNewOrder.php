<?php

namespace App\Jobs;

use App\Models\Order;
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

    private const MAX_REPORT_WAITS = 3;

    private const REPORT_WAIT_SECONDS = 20;

    /** Waiting for the report uses up attempts, so allow more than the error limit. */
    public int $tries = 6;

    public int $maxExceptions = 3;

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

        if (empty($order->fraud_data) && filled($order->customer_phone)) {
            if ($this->canWait()) {
                $this->release(self::REPORT_WAIT_SECONDS);

                return;
            }

            Log::info('Telegram alert sent without a courier report.', ['order' => $order->id]);
        }

        $telegram->request('sendMessage', [
            'chat_id'      => $telegram->chatId(),
            'text'         => mb_substr($message->text($order), 0, 4096),
            'reply_markup' => json_encode($message->keyboard($order)),
        ]);

        Cache::put($sentKey, true, now()->addDays(7));
    }

    /** A sync queue cannot run a released job later, so it must send right away. */
    private function canWait(): bool
    {
        return $this->job !== null
            && $this->job->getConnectionName() !== 'sync'
            && $this->attempts() <= self::MAX_REPORT_WAITS;
    }
}

