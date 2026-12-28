<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TelegramBotHandler
{
    public function __construct(
        private TelegramService $telegram,
        private TelegramOrderMessage $message,
        private OrderStatusService $statuses,
    ) {
    }

    public function handle(array $update): void
    {
        if (isset($update['callback_query'])) {
            $this->onButton($update['callback_query']);
        } elseif (isset($update['message']['reply_to_message'])) {
            $this->onReply($update['message']);
        }
    }

    private function onButton(array $query): void
    {
        $chatId    = (string) ($query['message']['chat']['id'] ?? '');
        $messageId = (int) ($query['message']['message_id'] ?? 0);

        if (! $this->isAllowedChat($chatId)) {
            $this->answer($query['id'], 'Not allowed.');
            return;
        }

        [$prefix, $orderId, $action, $argument] = array_pad(explode(':', (string) ($query['data'] ?? '')), 4, null);

        $order = $prefix === 'o' ? Order::find((int) $orderId) : null;

        if (! $order) {
            $this->answer($query['id'], 'Order not found.');
            return;
        }

        $name = $this->senderName($query['from'] ?? []);

        if ($action === 'b') {
            $this->answer($query['id']);
            $this->refresh($order, $chatId, $messageId);
            return;
        }

        if (in_array($action, ['c', 't', 'r'], true) && ! $this->message->allows($order, 'c')) {
            $this->answer($query['id'], 'This order can no longer be cancelled here.');
            $this->refresh($order, $chatId, $messageId);
            return;
        }

        if ($action === 'c') {
            $this->answer($query['id'], 'Choose a reason.');
            $this->telegram->request('editMessageReplyMarkup', [
                'chat_id'      => $chatId,
                'message_id'   => $messageId,
                'reply_markup' => json_encode($this->message->cancelKeyboard($order)),
            ]);
            return;
        }

        if ($action === 't') {
            $this->askForReason($order, $chatId, $messageId);
            $this->answer($query['id']);
            return;
        }

        if ($action === 'r') {
            $reason = TelegramOrderMessage::CANCEL_REASONS[(int) $argument] ?? null;

            $result = $reason
                ? $this->apply($order, 'c', $name, $chatId, $messageId, $reason)
                : 'Unknown reason.';
        } else {
            $result = $this->apply($order, (string) $action, $name, $chatId, $messageId);
        }

        $this->answer($query['id'], $result);
    }

    private function onReply(array $message): void
    {
        $chatId = (string) ($message['chat']['id'] ?? '');

        if (! $this->isAllowedChat($chatId)) {
            return;
        }

        $key     = "telegram_cancel_{$chatId}_" . (int) $message['reply_to_message']['message_id'];
        $pending = Cache::get($key);

        if (! $pending) {
            return;
        }

        $reason = trim((string) ($message['text'] ?? ''));

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $this->say($chatId, 'The reason must be 3 to 255 characters. Reply to the same message again.');
            return;
        }

        $order = Order::find($pending['order_id']);

        if (! $order) {
            $this->say($chatId, 'Order not found.');
            return;
        }

        Cache::forget($key);

        $result = $this->apply($order, 'c', $this->senderName($message['from'] ?? []), $chatId, $pending['message_id'], $reason);

        $this->say($chatId, "#{$order->order_number}: {$result}");
    }

    private function apply(Order $order, string $action, string $name, string $chatId, int $messageId, ?string $reason = null): string
    {
        $lock = Cache::lock("telegram_order_action_{$order->id}", 15);

        if (! $lock->get()) {
            return 'Another update is running. Try again.';
        }

        $footer = null;

        try {
            $order->refresh();

            if (! $this->message->allows($order, $action)) {
                $result = 'Not possible for the current order status.';
            } else {
                match ($action) {
                    'p' => $this->statuses->change($order, 'processing', "Status changed via Telegram by {$name}"),
                    'h' => $this->statuses->hold($order, "Held via Telegram by {$name}"),
                    'c' => $this->statuses->change($order, 'cancelled', "Cancelled via Telegram by {$name}: {$reason}", $reason),
                };

                $order->refresh();
                $result = "Updated to {$order->status_label}";
                $footer = "✏️ {$result} by {$name}, " . now('Asia/Dhaka')->format('d M, h:i A');
            }
        } catch (\DomainException $e) {
            $result = $e->getMessage();
        } finally {
            $lock->release();
        }

        $this->refresh($order, $chatId, $messageId, $footer);

        return $result;
    }

    private function askForReason(Order $order, string $chatId, int $messageId): void
    {
        $prompt = $this->telegram->request('sendMessage', [
            'chat_id'      => $chatId,
            'text'         => "Reply to this message with the cancel reason for #{$order->order_number}",
            'reply_markup' => json_encode(['force_reply' => true]),
        ]);

        Cache::put(
            "telegram_cancel_{$chatId}_{$prompt['message_id']}",
            ['order_id' => $order->id, 'message_id' => $messageId],
            now()->addMinutes(30)
        );

        $this->refresh($order, $chatId, $messageId);
    }

    private function refresh(Order $order, string $chatId, int $messageId, ?string $footer = null): void
    {
        try {
            $this->telegram->request('editMessageText', [
                'chat_id'      => $chatId,
                'message_id'   => $messageId,
                'text'         => mb_substr($this->message->text($order, $footer), 0, 4096),
                'reply_markup' => json_encode($this->message->keyboard($order)),
            ]);
        } catch (\RuntimeException $e) {
            // Telegram returns an error when nothing changed.
            if (! str_contains($e->getMessage(), 'message is not modified')) {
                Log::warning('Telegram message update failed: ' . $e->getMessage());
            }
        }
    }

    private function answer(string $queryId, string $text = ''): void
    {
        $this->telegram->request('answerCallbackQuery', [
            'callback_query_id' => $queryId,
            'text'              => Str::limit($text, 190),
        ]);
    }

    private function say(string $chatId, string $text): void
    {
        $this->telegram->sendMessage($text, $chatId);
    }

    private function isAllowedChat(string $chatId): bool
    {
        return $this->telegram->isEnabled() && $chatId !== '' && $chatId === $this->telegram->chatId();
    }

    private function senderName(array $from): string
    {
        $name = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));

        return Str::limit($name ?: ($from['username'] ?? 'Telegram user'), 60);
    }
}
