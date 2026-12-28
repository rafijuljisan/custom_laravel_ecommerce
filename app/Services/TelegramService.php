<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TelegramService
{
    public function token(): string
    {
        return trim((string) (Setting::get('telegram_bot_token', '') ?: config('services.telegram.bot_token')));
    }

    public function chatId(): string
    {
        return trim((string) (Setting::get('telegram_chat_id', '') ?: config('services.telegram.chat_id')));
    }

    public function isEnabled(): bool
    {
        return (bool) (int) Setting::get('telegram_enabled', '0');
    }

    /** Safe to call from business code: never throws, returns false on failure. */
    public function notify(string $text): bool
    {
        if (! $this->isEnabled()) {
            return false;
        }

        try {
            $this->sendMessage($text);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Telegram notification failed: ' . $e->getMessage());

            return false;
        }
    }

    public function getMe(?string $token = null): array
    {
        return $this->call('getMe', [], $token);
    }

    public function sendMessage(string $text, ?string $chatId = null, ?string $token = null): array
    {
        $chatId = trim($chatId ?? $this->chatId());

        if ($chatId === '') {
            throw new RuntimeException('Add the chat ID first.');
        }

        return $this->call('sendMessage', [
            'chat_id' => $chatId,
            'text'    => mb_substr($text, 0, 4096),
        ], $token);
    }

    /** @return array{id: string, name: string}|null */
    public function latestChat(?string $token = null): ?array
    {
        $updates = $this->call('getUpdates', ['offset' => -10], $token);

        foreach (array_reverse($updates) as $update) {
            $chat = $update['message']['chat']
                ?? $update['channel_post']['chat']
                ?? $update['my_chat_member']['chat']
                ?? null;

            if (! $chat) {
                continue;
            }

            $fullName = trim(($chat['first_name'] ?? '') . ' ' . ($chat['last_name'] ?? ''));

            return [
                'id'   => (string) $chat['id'],
                'name' => $chat['title'] ?? ($fullName ?: ($chat['username'] ?? 'Unknown')),
            ];
        }

        return null;
    }

    public function request(string $method, array $params = []): array
    {
        return $this->call($method, $params, null);
    }

    private function call(string $method, array $params, ?string $token): array
    {
        $token = trim($token ?? $this->token());

        if (! preg_match('/^\d+:[A-Za-z0-9_-]{30,}$/', $token)) {
            throw new RuntimeException('The bot token is missing or has an invalid format.');
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/{$method}", $params);
        } catch (ConnectionException $e) {
            // The original message contains the request URL (and therefore the token).
            throw new RuntimeException('Could not reach Telegram. Please check the server connection.');
        }

        if (! $response->successful() || $response->json('ok') !== true) {
            throw new RuntimeException(
                'Telegram: ' . ($response->json('description') ?? 'request failed (HTTP ' . $response->status() . ')')
            );
        }

        return (array) $response->json('result');
    }
}
