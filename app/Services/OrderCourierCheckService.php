<?php

namespace App\Services;

use App\Models\Order;
use App\Support\BdPhone;
use Illuminate\Support\Facades\Log;

/** "Check All Couriers" for one order, shared by the web page and the mobile API. */
class OrderCourierCheckService
{
    /**
     * @return array<int, string> Names of the checks that failed. One failure never blocks the others.
     */
    public function run(Order $order): array
    {
        if (BdPhone::normalize($order->customer_phone) === null) {
            throw new \DomainException('Enter a valid 11-digit mobile number before checking.');
        }

        $failed    = [];
        $steadfast = app(CourierService::class)->steadfast();

        app(CarrybeeHistoryService::class)->forget((string) $order->customer_phone);

        // Runs first so the fraud check below reuses this fresh, cached result.
        if ($steadfast->isConfigured()) {
            try {
                $steadfast->checkAndStore($order, fresh: true);
            } catch (\Throwable $e) {
                Log::warning('Steadfast history check failed: ' . $e->getMessage());
                $failed[] = 'Steadfast';
            }
        }

        try {
            $result = app(FraudCheckService::class)->check($order->customer_phone);

            $order->update([
                'fraud_status'     => $result['status'],
                'fraud_score'      => $result['score'],
                'fraud_data'       => $result['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fraud check failed: ' . $e->getMessage());
            $failed[] = 'Courier check';
        }

        $ratings = app(PathaoRatingService::class);

        if ($ratings->isConfigured() && ! $ratings->isPaused()) {
            try {
                $ratings->checkAndStore($order, fresh: true);
            } catch (\Throwable $e) {
                Log::warning('Pathao rating check failed: ' . $e->getMessage());
                $failed[] = 'Pathao rating';
            }
        }

        return $failed;
    }
}
