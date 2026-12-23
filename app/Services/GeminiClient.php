<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    private const FALLBACK_MODEL = 'gemini-3.1-flash-lite';
    private const ATTEMPTS       = 2;
    private const BUSY_STATUSES  = [429, 500, 502, 503, 504];

    /**
     * @param  array<string, mixed>  $schema
     * @param  int                   $budget  Total seconds allowed, including retries.
     * @return array<string, mixed>
     */
    public function json(string $prompt, array $schema, int $budget): array
    {
        $key = (string) Setting::get('gemini_api_key', '');

        if ($key === '') {
            throw new \RuntimeException('Add your Gemini API key in Settings → AI Address first.');
        }

        $primary  = (string) Setting::get('gemini_model', AddressAiService::DEFAULT_MODEL) ?: AddressAiService::DEFAULT_MODEL;
        $deadline = microtime(true) + $budget;

        foreach (array_unique([$primary, self::FALLBACK_MODEL]) as $model) {
            for ($attempt = 1; $attempt <= self::ATTEMPTS; $attempt++) {
                $remaining = (int) floor($deadline - microtime(true));

                if ($remaining < 5) {
                    break 2;
                }

                try {
                    $response = Http::timeout($remaining)
                        ->withHeaders(['x-goog-api-key' => $key])
                        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                            'contents'         => [['parts' => [['text' => $prompt]]]],
                            'generationConfig' => ['responseMimeType' => 'application/json', 'responseSchema' => $schema],
                        ]);
                } catch (ConnectionException $e) {
                    Log::warning("Gemini connection failed ({$model}): " . $e->getMessage());
                    continue;
                }

                if ($response->successful()) {
                    $text = collect($response->json('candidates.0.content.parts', []))
                        ->reject(fn ($part) => ! empty($part['thought']))
                        ->pluck('text')
                        ->implode('');

                    $data = json_decode($text, true);

                    if (! is_array($data)) {
                        throw new \RuntimeException('Gemini returned an unreadable response. Please try again.');
                    }

                    return $data;
                }

                Log::warning("Gemini error {$response->status()} ({$model}).");

                if ($response->status() === 404) {
                    break; // model not available: try the next one
                }

                if (! in_array($response->status(), self::BUSY_STATUSES, true)) {
                    throw new \RuntimeException(
                        'Gemini error ' . $response->status() . ': ' . $response->json('error.message', 'Request failed.')
                    );
                }

                if ($attempt < self::ATTEMPTS) {
                    sleep(2);
                }
            }
        }

        throw new \RuntimeException('Google AI is busy or your rate limit is reached. Please try again in a minute.');
    }
}
