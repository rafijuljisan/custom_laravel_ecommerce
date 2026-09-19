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

class SendFacebookConversionEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Total attempts Laravel will make before giving up and calling failed().
     */
    public int $tries = 4;

    /**
     * Seconds to wait between each retry (index 0 = wait before 2nd attempt, etc).
     */
    public array $backoff = [10, 30, 90];

    public function __construct(public int $fbCapiEventId)
    {
    }

    public function handle(): void
    {
        $event = FbCapiEvent::find($this->fbCapiEventId);

        if (! $event) {
            // Row was deleted/pruned — nothing to send.
            return;
        }

        $event->increment('attempts');

        try {
            $response = Http::timeout(8)->post($event->worker_url, $event->request_payload);
            $body     = $response->json();
            $status   = $response->status();

            // The worker may return HTTP 200 while relaying an error from Meta.
            $metaError = is_array($body) ? ($body['error'] ?? null) : null;
            $ok        = $response->successful() && empty($metaError);

            $message = null;
            if (! $ok) {
                $message = $metaError
                    ? 'Meta error: ' . json_encode($metaError)
                    : 'FB CAPI worker returned HTTP ' . $status;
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

            // 5xx, 408 and 429 are temporary: throw so $tries/$backoff apply.
            // Anything else (400/401/403, or a Meta error in a 200) will fail the
            // same way every time, so stop retrying.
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

            throw $e; // let the queue retry per $tries/$backoff
        }
    }

    public function failed(Throwable $exception): void
    {
        $event = FbCapiEvent::find($this->fbCapiEventId);

        if ($event) {
            $event->update([
                'status'        => 'failed',
                'error_message' => $exception->getMessage(),
            ]);
        }

        Log::error('FB CAPI event permanently failed after retries.', [
            'fb_capi_event_id' => $this->fbCapiEventId,
            'error'            => $exception->getMessage(),
        ]);
    }
}
