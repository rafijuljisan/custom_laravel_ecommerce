<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Order KPI calculations shared by the web dashboard (Livewire Orders
 * component) and the mobile API (Api\Admin\DashboardController), so the
 * numbers can never drift between the two surfaces.
 *
 * The web Orders.php component still computes these inline for now — this
 * is purely additive. Optionally swap Orders::render()'s inline block for
 * a call to this service later; not required for the mobile app to work.
 *
 * getStats() accepts an optional created_at range. With no range it behaves
 * exactly as before (all-time counts, 30-day GMV trend).
 */
class OrderStatsService
{
    public function getStats(?Carbon $from = null, ?Carbon $to = null): array
    {
        $scope = fn () => Order::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));

        $statusCounts = $scope()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $processingCount       = $statusCounts['processing'] ?? 0;
        $processingBookedCount = $scope()->where('status', 'processing')->whereNotNull('courier')->count();

        $deliveredCount = $statusCounts['delivered'] ?? 0;
        $returnedCount  = $statusCounts['returned'] ?? 0;
        $cancelledCount = $statusCounts['cancelled'] ?? 0;
        $deliveredBase  = $deliveredCount + $cancelledCount + $returnedCount;

        $stats = [
            'total'      => $scope()->count(),
            'flagged'    => $scope()->where('is_flagged', true)->count(),
            // Running to-do total — intentionally not filtered by date range.
            'incomplete' => IncompleteOrder::notRecovered()->count(),
            'gmv'        => $scope()->where('status', '!=', 'cancelled')->sum('total'),
            'gmv_trend_pct' => $this->gmvTrendPercent($from, $to),
            'processing_pct' => $processingCount > 0
                ? round(($processingBookedCount / $processingCount) * 100)
                : 0,
            'delivered_success_pct' => $deliveredBase > 0
                ? round(($deliveredCount / $deliveredBase) * 100)
                : 0,
        ];

        foreach (Order::STATUS_META as $status => $meta) {
            $stats[$status] = $statusCounts[$status] ?? 0;
        }

        return $stats;
    }

    private function gmvTrendPercent(?Carbon $from = null, ?Carbon $to = null): float
    {
        if ($from && $to) {
            // Compare against the equal-length period immediately before the range.
            $length   = $to->getTimestamp() - $from->getTimestamp() + 1;
            $prevTo   = $from->copy()->subSecond();
            $prevFrom = $from->copy()->subSeconds($length);

            $current  = $this->gmvBetween($from, $to);
            $previous = $this->gmvBetween($prevFrom, $prevTo);
        } else {
            // Legacy behaviour: last 30 days vs the 30 days before.
            $current = Order::where('status', '!=', 'cancelled')
                ->where('created_at', '>=', now()->subDays(30))
                ->sum('total');

            $previous = Order::where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
                ->sum('total');
        }

        if ((float) $previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100);
    }

    private function gmvBetween(Carbon $from, Carbon $to): float
    {
        return (float) Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }
}
