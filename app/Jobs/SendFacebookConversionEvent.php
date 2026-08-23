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

            $event->update([
                'response_payload' => $response->json(),
                'http_status'      => $response->status(),
                'status'           => $response->successful() ? 'sent' : 'failed',
                'error_message'    => $response->successful() ? null : 'Non-2xx response from worker.',
            ]);

            if (! $response->successful()) {
                // Trigger Laravel's built-in retry/backoff mechanism.
                $this->fail(new \RuntimeException('FB CAPI worker returned HTTP ' . $response->status()));
            }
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
