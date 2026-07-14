<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class FraudCheckService
{
    /**
     * Check a phone number across BD couriers.
     *
     * Returns:
     *   'status' => 'safe' | 'suspicious' | 'fraud' | 'unknown'
     *   'score'  => float (cancel_ratio 0-100, higher = worse)
     *   'raw'    => full response array from package
     */
    public function check(string $phone): array
    {
        $phone = $this->normalizePhone($phone);

        if (! preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            return $this->unknown('Invalid BD phone format');
        }

        try {
            Log::debug('FraudCheckService: calling CourierChecker with phone', ['phone' => $phone, 'length' => strlen($phone)]);
            $report    = \CourierChecker::check($phone);
            $aggregate = $report['aggregate'] ?? [];

            $cancelRatio     = $aggregate['cancel_ratio']     ?? null;
            $totalDeliveries = $aggregate['total_deliveries'] ?? 0;

            return [
                'status' => $this->determineStatus($cancelRatio, $totalDeliveries),
                'score'  => $cancelRatio,
                'raw'    => $report,
            ];

        } catch (\Throwable $e) {
            Log::warning('FraudCheckService error: ' . $e->getMessage());
            return $this->unknown($e->getMessage());
        }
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
