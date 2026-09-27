<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * Order KPI calculations shared by the web dashboard (Livewire Orders
 * component) and the mobile API (Api\Admin\DashboardController), so the
 * numbers can never drift between the two surfaces.
 *
 * The web Orders.php component still computes these inline for now — this
 * is purely additive. Optionally swap Orders::render()'s inline block for
 * a call to this service later; not required for the mobile app to work.
 */
class OrderStatsService
{
    public function getStats(): array
    {
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $processingCount       = $statusCounts['processing'] ?? 0;
        $processingBookedCount = Order::where('status', 'processing')->whereNotNull('courier')->count();

        $deliveredCount = $statusCounts['delivered'] ?? 0;
        $returnedCount  = $statusCounts['returned'] ?? 0;
        $cancelledCount = $statusCounts['cancelled'] ?? 0;
        $deliveredBase  = $deliveredCount + $cancelledCount + $returnedCount;

        $stats = [
            'total'      => Order::count(),
            'flagged'    => Order::where('is_flagged', true)->count(),
            'incomplete' => IncompleteOrder::notRecovered()->count(),
            'gmv'        => Order::where('status', '!=', 'cancelled')->sum('total'),
            'gmv_trend_pct' => $this->gmvTrendPercent(),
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

    private function gmvTrendPercent(): float
    {
        $current = Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('total');

        $previous = Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
            ->sum('total');

        if ((float) $previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100);
    }
}