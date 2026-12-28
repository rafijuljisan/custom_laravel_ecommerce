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

        $errors = [];

        if ($fresh) {
            app(CarrybeeHistoryService::class)->forget($phone);
        }

        // Steadfast runs first so the fraud check reuses its fresh cache.
        $steadfast = $this->steadfast($phone, $fresh, $errors);
        $fraud     = app(FraudCheckService::class)->check($phone);
        $rating    = $this->pathaoRating($phone, $fresh, $errors);

        return $this->store($phone, [
            'fraud'         => $fraud['raw'],
            'status'        => $fraud['status'],
            'steadfast'     => $steadfast,
            'pathao_rating' => $rating,
            'errors'        => $errors,
            'checked_at'    => now()->toIso8601String(),
        ]);
    }

    /** Checks one courier again and keeps the rest of $result. */
    public function retry(array $result, string $phone, string $courier): array
    {
        unset($result['errors'][$courier]);

        if ($courier === 'steadfast') {
            $result['steadfast'] = $this->steadfast($phone, true, $result['errors']);
        }

        if ($courier === 'carrybee') {
            app(CarrybeeHistoryService::class)->forget($phone);
        }

        $fraud = app(FraudCheckService::class)->recheck($phone, $courier, $result['fraud']);

        $result['fraud']  = $fraud['raw'];
        $result['status'] = $fraud['status'];

        if ($courier === 'pathao') {
            $result['pathao_rating'] = $this->pathaoRating($phone, true, $result['errors'])
                ?? $result['pathao_rating'];
        }

        return $this->store($phone, $result);
    }

    private function steadfast(string $phone, bool $fresh, array &$errors): array
    {
        $service = app(SteadfastService::class);

        if (! $service->isConfigured()) {
            return [];
        }

        try {
            return $service->history($phone, $fresh);
        } catch (\Throwable $e) {
            Log::warning('Fraud checker: Steadfast failed: ' . $e->getMessage());
            $errors['steadfast'] = $e->getMessage();

            return [];
        }
    }

    private function pathaoRating(string $phone, bool $fresh, array &$errors): ?string
    {
        $ratings = app(PathaoRatingService::class);

        if (! $ratings->isConfigured()) {
            return null;
        }

        if ($ratings->isPaused()) {
            $errors['pathao'] = 'Pathao rating checks are paused. Try again later.';

            return null;
        }

        try {
            return $ratings->rating($phone, $fresh);
        } catch (\Throwable $e) {
            Log::warning('Fraud checker: Pathao rating failed: ' . $e->getMessage());
            $errors['pathao'] = $e->getMessage();

            return null;
        }
    }

    /** Failed results are cached briefly so they can be retried soon. */
    private function store(string $phone, array $result): array
    {
        $failed = $result['errors'] !== []
            || collect($result['fraud'])->contains(fn ($row) => is_array($row) && isset($row['error']));

        Cache::put(
            $this->key($phone),
            $result,
            $failed ? now()->addMinutes(self::ERROR_CACHE_MINUTES) : now()->addHours(self::CACHE_HOURS)
        );

        return $result;
    }

    private function key(string $phone): string
    {
        return 'courier_lookup:' . hash('sha256', $phone);
    }
}
