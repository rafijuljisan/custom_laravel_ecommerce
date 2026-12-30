<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class FraudCheckService
{
    public const COURIERS = ['steadfast', 'pathao', 'redx', 'paperfly', 'carrybee'];

    /** Couriers read through the czbd-courier package. Steadfast uses its documented API instead. */
    private const PACKAGE_COURIERS = [
        'pathao'   => \Czbd\CourierChecker\Services\PathaoService::class,
        'redx'     => \Czbd\CourierChecker\Services\RedxService::class,
        'paperfly' => \Czbd\CourierChecker\Services\PaperflyService::class,
    ];

    /**
     * Check a phone number across all couriers.
     *
     * @return array{status: string, score: ?float, raw: array}
     */
    public function check(string $phone): array
    {
        $phone = $this->normalizePhone($phone);

        if (! $this->isValidPhone($phone)) {
            return ['status' => 'unknown', 'score' => null, 'raw' => ['error' => 'Invalid BD phone format']];
        }

        $raw = array_fill_keys(self::COURIERS, null);

        foreach (self::COURIERS as $courier) {
            $raw = $this->fetch($raw, $courier, $phone);
        }

        return $this->summarize($raw);
    }

    /**
     * Check one courier again and keep the other couriers' saved results.
     *
     * @return array{status: string, score: ?float, raw: array}
     */
    public function recheck(string $phone, string $courier, array $raw): array
    {
        if (! in_array($courier, self::COURIERS, true)) {
            throw new \DomainException('Unknown courier.');
        }

        $phone = $this->normalizePhone($phone);

        if (! $this->isValidPhone($phone)) {
            throw new \DomainException('Enter a valid 11-digit mobile number before checking.');
        }

        unset($raw['error']);

        return $this->summarize($this->fetch($raw, $courier, $phone));
    }

    /** Puts one courier's result (or error) into $raw. Never throws. */
    private function fetch(array $raw, string $courier, string $phone): array
    {
        $raw[$courier]     = null;
        $raw['no_history'] = array_values(array_diff($raw['no_history'] ?? [], [$courier]));

        try {
            if ($courier === 'steadfast') {
                unset($raw['steadfast_score']);

                $sf                     = app(SteadfastService::class)->history($phone);
                $raw['steadfast_score'] = $sf;

                $delivered = $sf['delivered_count'] ?? null;
                $cancelled = $sf['cancelled_count'] ?? null;

                if ($delivered !== null && $cancelled !== null && ($delivered + $cancelled) > 0) {
                    $raw['steadfast'] = [
                        'success'       => $delivered,
                        'cancel'        => $cancelled,
                        'total'         => $delivered + $cancelled,
                        'success_ratio' => round($delivered / ($delivered + $cancelled) * 100, 2),
                    ];
                }

                return $raw;
            }

            if ($courier === 'carrybee') {
                $carrybee = app(CarrybeeHistoryService::class);

                if (! $carrybee->isConfigured()) {
                    return $raw;
                }

                $stats = $carrybee->check($phone);
            } else {
                if ($courier === 'pathao') {
                    $this->useSavedPathaoLogin();
                }

                $stats = app(self::PACKAGE_COURIERS[$courier])->getDeliveryStats($phone);
            }

            // No finished parcels means unknown, not a clean 0% record.
            if (is_numeric($stats['success'] ?? null) && is_numeric($stats['cancel'] ?? null)
                && ((int) $stats['success'] + (int) $stats['cancel']) === 0) {
                $raw['no_history'][] = $courier;
            } else {
                $raw[$courier] = $stats;
            }
        } catch (\Throwable $e) {
            Log::warning("FraudCheckService: {$courier} check failed: " . $e->getMessage());
            $raw[$courier] = ['error' => $e->getMessage()];
        }

        return $raw;
    }

    /**
     * The package reads its login from .env by default. Use the one saved in
     * Settings → Courier instead. Both key spellings are set because package
     * versions differ. A blank Settings login leaves the .env values in place.
     */
    private function useSavedPathaoLogin(): void
    {
        $username = trim((string) Setting::get('pathao_username', ''));
        $password = (string) Setting::get('pathao_password', '');

        if ($username === '' || $password === '') {
            return;
        }

        config([
            'courier-checker.pathao.user'      => $username,
            'courier-checker.pathao.password'  => $password,
            'courier-checker.pathao.users'     => $username,
            'courier-checker.pathao.passwords' => $password,
        ]);
    }

    /** Builds the totals, score and status from the courier rows. */
    private function summarize(array $raw): array
    {
        $success = 0;
        $cancel  = 0;

        foreach (self::COURIERS as $courier) {
            $row = $raw[$courier] ?? null;

            if (is_array($row) && ! isset($row['error'])
                && is_numeric($row['success'] ?? null) && is_numeric($row['cancel'] ?? null)) {
                $success += (int) $row['success'];
                $cancel  += (int) $row['cancel'];
            }
        }

        $total = $success + $cancel;

        $raw['aggregate'] = [
            'total_success'    => $success,
            'total_cancel'     => $cancel,
            'total_deliveries' => $total,
            'success_ratio'    => $total > 0 ? round($success / $total * 100, 2) : null,
            'cancel_ratio'     => $total > 0 ? round($cancel / $total * 100, 2) : null,
        ];

        // Without exact counts, fall back to Steadfast's own ratio.
        $score = $raw['aggregate']['cancel_ratio'] ?? $raw['steadfast_score']['cancellation_ratio'] ?? null;
        $score = $score === null ? null : (float) $score;

        return [
            'status' => match (true) {
                $score === null => 'unknown',
                $score >= 70    => 'fraud',
                $score >= 40    => 'suspicious',
                default         => 'safe',
            },
            'score' => $score,
            'raw'   => $raw,
        ];
    }

    private function isValidPhone(string $phone): bool
    {
        return (bool) preg_match('/^01[3-9][0-9]{8}$/', $phone);
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }
}
