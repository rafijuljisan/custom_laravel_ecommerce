<?php

namespace App\Services;

use App\Models\Order;
use App\Support\BdPhone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/** Looks up one phone number across all couriers. Saves nothing to the database. */
class CourierLookupService
{
    private const CACHE_HOURS         = 6;
    private const ERROR_CACHE_MINUTES = 5;
    private const MAX_PER_MINUTE      = 20;

    /** Accepts Bangla or English digits. Null = not a valid mobile number. */
    public function normalizeInput(string $input): ?string
    {
        return BdPhone::normalize(strtr(trim($input), [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]));
    }

    /** Seconds to wait, or null when the check may run. Cached results are free. */
    public function retryAfter(int $userId, string $phone, bool $fresh): ?int
    {
        if (! $fresh && $this->cached($phone) !== null) {
            return null;
        }

        $key = 'fraud-checker:' . $userId;

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_MINUTE)) {
            return RateLimiter::availableIn($key);
        }

        RateLimiter::hit($key, 60);

        return null;
    }

    /** @return array{counts: array<string, int>, orders: \Illuminate\Support\Collection}|null */
    public function shopHistory(string $phone): ?array
    {
        $key = RepeatOrderGuard::phoneKey($phone);

        if (! $key) {
            return null;
        }

        $statuses = Order::where('phone_key', $key)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'counts' => [
                'total'     => (int) $statuses->sum(),
                'delivered' => (int) $statuses->get('delivered', 0),
                'returned'  => (int) $statuses->get('returned', 0) + (int) $statuses->get('returning', 0),
                'cancelled' => (int) $statuses->get('cancelled', 0),
            ],
            'orders' => Order::where('phone_key', $key)
                ->latest()
                ->limit(10)
                ->get(['id', 'order_number', 'customer_name', 'status', 'total', 'created_at']),
        ];
    }

    public function cached(string $phone): ?array
    {
        $cached = Cache::get($this->key($phone));

        return is_array($cached) ? $cached : null;
    }

    /**
     * @param string $phone Normalised 11-digit number.
     *
     * @return array{fraud: array, status: string, steadfast: array, pathao_rating: ?string, errors: array, checked_at: string}
     */
    public function lookup(string $phone, bool $fresh = false): array
    {
        if (! $fresh && ($cached = $this->cached($phone))) {
            return $cached;
        }

        $errors    = [];
        $steadfast = [];
        $rating    = null;

        // Steadfast runs first so the fraud check below reuses its fresh cache.
        $steadfastService = app(SteadfastService::class);

        if ($steadfastService->isConfigured()) {
            try {
                $steadfast = $steadfastService->history($phone, $fresh);
            } catch (\Throwable $e) {
                Log::warning('Fraud checker: Steadfast failed: ' . $e->getMessage());
                $errors['steadfast'] = $e->getMessage();
            }
        }

        if ($fresh) {
            app(CarrybeeHistoryService::class)->forget($phone);
        }

        $fraud = app(FraudCheckService::class)->check($phone);

        $ratings = app(PathaoRatingService::class);

        if ($ratings->isConfigured()) {
            if ($ratings->isPaused()) {
                $errors['pathao'] = 'Pathao rating checks are paused. Try again later.';
            } else {
                try {
                    $rating = $ratings->rating($phone, $fresh);
                } catch (\Throwable $e) {
                    Log::warning('Fraud checker: Pathao rating failed: ' . $e->getMessage());
                    $errors['pathao'] = $e->getMessage();
                }
            }
        }

        $result = [
            'fraud'         => $fraud['raw'],
            'status'        => $fraud['status'],
            'steadfast'     => $steadfast,
            'pathao_rating' => $rating,
            'errors'        => $errors,
            'checked_at'    => now()->toIso8601String(),
        ];

        $hasFailure = $errors !== []
            || collect($fraud['raw'])->contains(fn ($row) => is_array($row) && isset($row['error']));

        Cache::put(
            $this->key($phone),
            $result,
            $hasFailure ? now()->addMinutes(self::ERROR_CACHE_MINUTES) : now()->addHours(self::CACHE_HOURS)
        );

        return $result;
    }

    private function key(string $phone): string
    {
        return 'courier_lookup:' . hash('sha256', $phone);
    }
}
