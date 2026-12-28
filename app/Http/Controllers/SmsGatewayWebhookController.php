<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\SmsLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class SmsGatewayWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        if (! $this->isSigned($request)) {
            return response()->json(['status' => 'error', 'message' => 'Invalid signature.'], 401);
        }

        $id    = (string) $request->input('payload.messageId', '');
        $state = Str::afterLast((string) $request->input('event', ''), ':');

        if ($id !== '' && in_array($state, ['sent', 'delivered', 'failed'], true)) {
            SmsLog::where('gateway_id', $id)->first()
                ?->advanceTo($state, $request->input('payload.reason'));
        }

        return response()->json(['status' => 'success']);
    }

    private function isSigned(Request $request): bool
    {
        try {
            $key = Crypt::decryptString((string) Setting::get('sms_gateway_signing_key', ''));
        } catch (\Throwable $e) {
            return false;
        }

        $timestamp = (string) $request->header('X-Timestamp', '');

        if ($key === '' || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 86400) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha256', $request->getContent() . $timestamp, $key),
            strtolower((string) $request->header('X-Signature', ''))
        );
    }
}
