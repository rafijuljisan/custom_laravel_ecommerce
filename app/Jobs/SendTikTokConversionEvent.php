<?php

namespace App\Jobs;

use App\Models\FbCapiEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendTikTokConversionEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 90];

    public function __construct(public int $eventRowId)
    {
        // Never run before the transaction that created the row has committed.
        $this->afterCommit();
    }

    public function handle(): void
    {
        $event = FbCapiEvent::find($this->eventRowId);

        if (! $event) {
            return;
        }

        $event->increment('attempts');

        try {
            $response = Http::timeout(10)->post($event->worker_url, $event->request_payload);
            $body     = $response->json();
            $status   = $response->status();

            // TikTok answers HTTP 200 with {"code": 0} on success; any other code is an error.
            $code = is_array($body) ? ($body['code'] ?? null) : null;
            $ok   = $response->successful() && is_scalar($code) && (int) $code === 0;

            $message = null;
            if (! $ok) {
                $detail = is_array($body) ? ($body['message'] ?? $body['error'] ?? null) : null;

                // The detail can be an array/object (e.g. nested error from the worker or TikTok).
                if (is_array($detail)) {
                    $detail = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                $codeText = is_scalar($code) ? (string) $code : null;

                $message = $detail
                    ? 'TikTok error' . ($codeText !== null ? " ({$codeText})" : '') . ': ' . $detail
                    : 'TikTok worker returned HTTP ' . $status;

                $message = mb_substr($message, 0, 1000);
            }

            $event->update([
                'response_payload' => $body,
                'http_status'      => $status,
                'status'           => $ok ? 'sent' : 'failed',
                'error_message'    => $message,
            ]);

            if ($ok) {
                return;
            }

            // 5xx, 408 and 429 are temporary; anything else fails identically every time.
            $retryable = $status >= 500 || in_array($status, [408, 429], true);

            if ($retryable) {
                throw new \RuntimeException($message);
            }

            $this->fail(new \RuntimeException($message));
        } catch (Throwable $e) {
            $event->update([
                'status'        => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $exception): void
    {
        $event = FbCapiEvent::find($this->eventRowId);

        if ($event) {
            $event->update([
                'status'        => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
        }

        Log::error('TikTok event permanently failed after retries.', [
            'fb_capi_event_id' => $this->eventRowId,
            'error'            => $exception->getMessage(),
        ]);
    }
}
