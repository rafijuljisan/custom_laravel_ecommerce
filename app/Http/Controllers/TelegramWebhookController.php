<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\TelegramBotHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request, TelegramBotHandler $handler): JsonResponse
    {
        $secret = (string) Setting::get('telegram_webhook_secret', '');

        abort_unless(
            $secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')),
            403
        );

        try {
            $handler->handle($request->all());
        } catch (\Throwable $e) {
            // Still answer 200, otherwise Telegram keeps resending the same update.
            Log::error('Telegram webhook failed: ' . $e->getMessage());
        }

        return response()->json(['ok' => true]);
    }
}
