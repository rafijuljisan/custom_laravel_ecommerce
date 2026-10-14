<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class FraudCheckService
{
    /**
     * Couriers still read through the czbd-courier package. Steadfast is
     * deliberately NOT here: the package logs in to the Steadfast website
     * with a password, so Steadfast comes from SteadfastService instead
     * (the documented /fraud_check/score/{phone} endpoint).
     */
    private const PACKAGE_COURIERS = [
        'pathao'   => \Czbd\CourierChecker\Services\PathaoService::class,
        'redx'     => \Czbd\CourierChecker\Services\RedxService::class,
        'paperfly' => \Czbd\CourierChecker\Services\PaperflyService::class,
    ];

    /**
     * Check a phone number across BD couriers.
     *
     * Returns:
     *   'status' => 'safe' | 'suspicious' | 'fraud' | 'unknown'
     *   'score'  => float|null (cancel ratio 0-100, higher = worse)
     *   'raw'    => per-courier results + 'aggregate'
     */
    public function check(string $phone): array
    {
        $phone = $this->normalizePhone($phone);

        if (! preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            return $this->unknown('Invalid BD phone format');
        }

        $raw = [
            'steadfast' => null,
            'pathao'    => null,
            'redx'      => null,
            'paperfly'  => null,
            'carrybee'  => null,
        ];

        $totalSuccess = 0;
        $totalCancel  = 0;
        $sfCancelRatio = null;

        // ── Steadfast: documented API, shared 6-hour cache with checkAndStore() ──
        try {
            $sf = Cache::remember(
                'steadfast_fraud_score:' . $phone,
                now()->addHours(6),
                fn () => app(SteadfastService::class)->fraudCheck($phone)
            );

            $raw['steadfast_score'] = $sf;
            $sfCancelRatio          = $sf['cancellation_ratio'] ?? null;

            $delivered = $sf['delivered_count'] ?? null;
            $cancelled = $sf['cancelled_count'] ?? null;

            // Only show/aggregate Steadfast here when exact counts exist.
            // Otherwise the Steadfast History card is the place to read it.
            if ($delivered !== null && $cancelled !== null && ($delivered + $cancelled) > 0) {
                $total = $delivered + $cancelled;

                $raw['steadfast'] = [
                    'success'       => $delivered,
                    'cancel'        => $cancelled,
                    'total'         => $total,
                    'success_ratio' => round(($delivered / $total) * 100, 2),
                ];

                $totalSuccess += $delivered;
                $totalCancel  += $cancelled;
            }
        } catch (\Throwable $e) {
            Log::warning('FraudCheckService: Steadfast check failed: ' . $e->getMessage());
            $raw['steadfast'] = ['error' => $e->getMessage()];
        }

        // ── Carrybee: merchant-dashboard customer lookup (the package's Carrybee call no longer works) ──
        try {
            $carrybee = app(CarrybeeHistoryService::class);

            if ($carrybee->isConfigured()) {
                $cb = $carrybee->check($phone);

                // No finished parcels = unknown, not a clean 0% record: leave it out.
                if (($cb['total'] ?? 0) > 0) {
                    $raw['carrybee'] = $cb;
                    $totalSuccess   += (int) $cb['success'];
                    $totalCancel    += (int) $cb['cancel'];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('FraudCheckService: Carrybee check failed: ' . $e->getMessage());
            $raw['carrybee'] = ['error' => $e->getMessage()];
        }

        // ── Other couriers: package services, one failure never blocks the rest ──
        foreach (self::PACKAGE_COURIERS as $key => $class) {
            try {
                $stats = app($class)->getDeliveryStats($phone);

                if (isset($stats['success'], $stats['cancel']) && is_numeric($stats['success']) && is_numeric($stats['cancel'])) {
                    $success = (int) $stats['success'];
                    $cancel  = (int) $stats['cancel'];

                    // No finished parcels = unknown, not a clean 0% record: leave it out.
                    if (($success + $cancel) === 0) {
                        continue;
                    }

                    $raw[$key]     = $stats;
                    $totalSuccess += $success;
                    $totalCancel  += $cancel;
                } else {
                    $raw[$key] = $stats; // error array from the package, kept for debugging
                }
            } catch (\Throwable $e) {
                Log::warning("FraudCheckService: {$key} check failed: " . $e->getMessage());
                $raw[$key] = ['error' => $e->getMessage()];
            }
        }

        $total = $totalSuccess + $totalCancel;

        $raw['aggregate'] = [
            'total_success'    => $totalSuccess,
            'total_cancel'     => $totalCancel,
            'total_deliveries' => $total,
            'success_ratio'    => $total > 0 ? round(($totalSuccess / $total) * 100, 2) : null,
            'cancel_ratio'     => $total > 0 ? round(($totalCancel / $total) * 100, 2) : null,
        ];

        if ($total > 0) {
            $cancelRatio = $raw['aggregate']['cancel_ratio'];
            $basis       = $total;
        } elseif ($sfCancelRatio !== null) {
            // No exact counts anywhere: fall back to Steadfast's own ratio.
            $cancelRatio = (float) $sfCancelRatio;
            $basis       = 1;
        } else {
            $cancelRatio = null;
            $basis       = 0;
        }

        return [
            'status' => $this->determineStatus($cancelRatio, $basis),
            'score'  => $cancelRatio,
            'raw'    => $raw,
        ];
    }

    // ---------------------------------------------------------------

    private function determineStatus(?float $cancelRatio, int $totalDeliveries): string
    {
        if ($cancelRatio === null || $totalDeliveries === 0) {
            return 'unknown';
        }
        if ($cancelRatio >= 70) return 'fraud';
        if ($cancelRatio >= 40) return 'suspicious';
        return 'safe';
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

    private function unknown(string $reason = ''): array
    {
        return ['status' => 'unknown', 'score' => null, 'raw' => ['error' => $reason]];
    }
}
