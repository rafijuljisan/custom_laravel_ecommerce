<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AnalyticsReportController extends Controller
{
    public function pdf(Request $request)
    {
        // Read params stored by Livewire component
        $period   = session('analytics_pdf_period', 'monthly');
        $dateFrom = session('analytics_pdf_date_from');
        $dateTo   = session('analytics_pdf_date_to');

        [$from, $to] = $this->periodRange($period, $dateFrom, $dateTo);

        // ── KPIs ──────────────────────────────────────────────────────────────
        $baseQ = Order::where('payment_status', 'paid')->whereBetween('created_at', [$from, $to]);
        $allQ  = Order::whereBetween('created_at', [$from, $to]);

        $revenue     = (float) $baseQ->sum('total');
        $baseCount   = (int)   $baseQ->count();
        $kpis = [
            'revenue'       => $revenue,
            'orders'        => $allQ->count(),
            'avg_order'     => $baseCount > 0 ? $revenue / $baseCount : 0,
            'new_customers' => User::where('is_admin', false)->whereBetween('created_at', [$from, $to])->count(),
        ];

        // ── Order status breakdown ─────────────────────────────────────────────
        $counts = Order::whereBetween('created_at', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
        $total = array_sum($counts);
        $orderStatus = [];
        foreach (['pending','processing','shipped','delivered','cancelled'] as $s) {
            $c = $counts[$s] ?? 0;
            $orderStatus[$s] = ['count' => $c, 'percentage' => $total > 0 ? round(($c / $total) * 100, 1) : 0];
        }
        $orderStatus['total'] = $total;

        // ── Payment methods ────────────────────────────────────────────────────
        $paymentMethods = Order::whereBetween('created_at', [$from, $to])
            ->whereNotNull('payment_method')
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total) as revenue'))
            ->groupBy('payment_method')
            ->orderByDesc('count')
            ->get();

        // ── Best selling products ──────────────────────────────────────────────
        $bestProducts = OrderItem::whereBetween('created_at', [$from, $to])
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('COUNT(DISTINCT order_id) as order_count')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        // ── Recent orders ──────────────────────────────────────────────────────
        $orders = Order::whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        // ── Top cities ─────────────────────────────────────────────────────────
        $cities = Order::whereBetween('created_at', [$from, $to])
            ->whereNotNull('city')
            ->select('city', DB::raw('COUNT(*) as order_count'), DB::raw('SUM(total) as revenue'))
            ->groupBy('city')
            ->orderByDesc('order_count')
            ->limit(10)
            ->get();

        // ── Render Blade to HTML ───────────────────────────────────────────────
        $html = view('pdf.report', compact(
            'period', 'kpis', 'orderStatus', 'paymentMethods',
            'bestProducts', 'orders', 'cities'
        ) + [
            'dateFrom' => $from->format('d M Y'),
            'dateTo'   => $to->format('d M Y'),
        ])->render();

        // Strip any non-UTF-8 bytes before handing to mPDF
        $html = iconv('UTF-8', 'UTF-8//IGNORE', $html);

        // ── Generate PDF ───────────────────────────────────────────────────────
        $mpdf = new \Mpdf\Mpdf([
            'mode'         => 'utf-8',
            'format'       => 'A4',
            'margin_top'   => 0,
            'margin_bottom'=> 0,
            'margin_left'  => 0,
            'margin_right' => 0,
            'default_font' => 'dejavusans',
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont   = true;
        $mpdf->WriteHTML($html);

        $filename = 'report-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.pdf';

        // Output directly — no Livewire in the way
        $mpdf->Output($filename, \Mpdf\Output\Destination::DOWNLOAD);
        exit;
    }

    private function periodRange(string $period, ?string $dateFrom, ?string $dateTo): array
    {
        return match($period) {
            'daily'   => [Carbon::today(),               Carbon::today()->endOfDay()],
            'weekly'  => [Carbon::now()->startOfWeek(),  Carbon::now()->endOfWeek()],
            'monthly' => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
            'yearly'  => [Carbon::now()->startOfYear(),  Carbon::now()->endOfYear()],
            'custom'  => [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ],
            default   => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
        };
    }
}
