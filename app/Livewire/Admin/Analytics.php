<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Computed;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Coupon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Layout('components.layouts.admin')]
#[Title('Reports & Analytics')]
class Analytics extends Component
{
    public string $period = 'monthly'; // daily | weekly | monthly | yearly
    public string $tab    = 'sales';   // sales | products | customers | coupons

    // Date range for custom filtering
    public ?string $dateFrom = null;
    public ?string $dateTo   = null;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo   = now()->format('Y-m-d');
    }

    // ── Period helpers ─────────────────────────────────────────────────────────

    private function periodRange(): array
    {
        return match($this->period) {
            'daily'   => [Carbon::today(),                Carbon::today()->endOfDay()],
            'weekly'  => [Carbon::now()->startOfWeek(),   Carbon::now()->endOfWeek()],
            'monthly' => [Carbon::now()->startOfMonth(),  Carbon::now()->endOfMonth()],
            'yearly'  => [Carbon::now()->startOfYear(),   Carbon::now()->endOfYear()],
            'custom'  => [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()],
            default   => [Carbon::now()->startOfMonth(),  Carbon::now()->endOfMonth()],
        };
    }

    private function prevPeriodRange(): array
    {
        [$from, $to] = $this->periodRange();
        $diff = $from->diffInSeconds($to);
        return [
            $from->copy()->subSeconds($diff + 1),
            $from->copy()->subSecond(),
        ];
    }

    // ── Summary KPIs ───────────────────────────────────────────────────────────

    #[Computed]
    public function summaryKpis(): array
    {
        [$from, $to] = $this->periodRange();
        [$prevFrom, $prevTo] = $this->prevPeriodRange();

        $baseQ    = Order::where('payment_status', 'paid')->whereBetween('created_at', [$from, $to]);
        $prevQ    = Order::where('payment_status', 'paid')->whereBetween('created_at', [$prevFrom, $prevTo]);
        $allQ     = Order::whereBetween('created_at', [$from, $to]);
        $prevAllQ = Order::whereBetween('created_at', [$prevFrom, $prevTo]);

        $revenue     = (float) $baseQ->sum('total');
        $prevRevenue = (float) $prevQ->sum('total');

        $orders     = $allQ->count();
        $prevOrders = $prevAllQ->count();

        $avgOrder     = $orders     > 0 ? $revenue / max($baseQ->count(), 1)     : 0;
        $prevAvgOrder = $prevOrders > 0 ? (float) $prevQ->sum('total') / max($prevQ->count(), 1) : 0;

        $newCustomers     = User::where('is_admin', false)->whereBetween('created_at', [$from, $to])->count();
        $prevNewCustomers = User::where('is_admin', false)->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        return [
            'revenue'      => ['value' => $revenue,      'prev' => $prevRevenue,      'format' => 'currency'],
            'orders'       => ['value' => $orders,        'prev' => $prevOrders,        'format' => 'number'],
            'avg_order'    => ['value' => $avgOrder,      'prev' => $prevAvgOrder,      'format' => 'currency'],
            'new_customers'=> ['value' => $newCustomers,  'prev' => $prevNewCustomers,  'format' => 'number'],
        ];
    }

    // ── Revenue Chart Data ─────────────────────────────────────────────────────

    #[Computed]
    public function revenueChartData(): array
    {
        [$from, $to] = $this->periodRange();

        $groupFormat = match($this->period) {
            'daily'        => '%H:00',
            'weekly'       => '%a',
            'monthly'      => '%d',
            'yearly'       => '%b',
            default        => '%d %b',
        };

        $rows = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$groupFormat}') as label"),
                DB::raw('SUM(total) as revenue'),
                DB::raw('COUNT(*) as order_count')
            )
            ->groupBy('label')
            ->orderBy(DB::raw("MIN(created_at)"))
            ->get();

        return [
            'labels'  => $rows->pluck('label')->toArray(),
            'revenue' => $rows->pluck('revenue')->map(fn($v) => (float) $v)->toArray(),
            'orders'  => $rows->pluck('order_count')->toArray(),
        ];
    }

    // ── Best Selling Products ──────────────────────────────────────────────────

    #[Computed]
    public function bestSellingProducts(): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->periodRange();

        return OrderItem::whereBetween('created_at', [$from, $to])
            ->select(
                'product_id',
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('COUNT(DISTINCT order_id) as order_count')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $item->product = Product::find($item->product_id);
                return $item;
            });
    }

    // ── Order Status Breakdown ─────────────────────────────────────────────────

    #[Computed]
    public function orderStatusBreakdown(): array
    {
        [$from, $to] = $this->periodRange();

        $counts = Order::whereBetween('created_at', [$from, $to])
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $total = array_sum($counts);
        $statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        return collect($statuses)->mapWithKeys(function ($s) use ($counts, $total) {
            $count = $counts[$s] ?? 0;
            return [$s => [
                'count'      => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
            ]];
        })->toArray() + ['total' => $total];
    }

    // ── Customer Acquisition ───────────────────────────────────────────────────

    #[Computed]
    public function customerAcquisitionData(): array
    {
        [$from, $to] = $this->periodRange();

        $groupFormat = match($this->period) {
            'daily'   => '%H:00',
            'weekly'  => '%a',
            'monthly' => '%d',
            'yearly'  => '%b',
            default   => '%d %b',
        };

        $rows = User::where('is_admin', false)
            ->whereBetween('created_at', [$from, $to])
            ->select(
                DB::raw("DATE_FORMAT(created_at, '{$groupFormat}') as label"),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('label')
            ->orderBy(DB::raw('MIN(created_at)'))
            ->get();

        return [
            'labels' => $rows->pluck('label')->toArray(),
            'counts' => $rows->pluck('count')->toArray(),
        ];
    }

    // ── Coupon Usage Report ────────────────────────────────────────────────────

    #[Computed]
    public function couponUsageReport(): \Illuminate\Support\Collection
    {
        // Since orders table has no coupon_code column, we query coupons
        // and show their metadata. Actual usage tracking would require
        // a coupon_id column on orders — flag this for future migration.
        return Coupon::select(
                'id', 'code', 'type', 'value', 'min_spend',
                'expires_at', 'is_active', 'created_at'
            )
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($coupon) {
                $coupon->usage_count   = 0; // Requires coupon_id on orders table
                $coupon->total_discount = 0;
                return $coupon;
            });
    }

    // ── Payment Method Breakdown ───────────────────────────────────────────────

    #[Computed]
    public function paymentMethodBreakdown(): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->periodRange();

        return Order::whereBetween('created_at', [$from, $to])
            ->whereNotNull('payment_method')
            ->select(
                'payment_method',
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(total) as revenue')
            )
            ->groupBy('payment_method')
            ->orderByDesc('count')
            ->get();
    }

    // ── Top Cities ─────────────────────────────────────────────────────────────

    #[Computed]
    public function topCities(): \Illuminate\Support\Collection
    {
        [$from, $to] = $this->periodRange();

        return Order::whereBetween('created_at', [$from, $to])
            ->whereNotNull('city')
            ->select(
                'city',
                DB::raw('COUNT(*) as order_count'),
                DB::raw('SUM(total) as revenue')
            )
            ->groupBy('city')
            ->orderByDesc('order_count')
            ->limit(10)
            ->get();
    }

    // ── Export ─────────────────────────────────────────────────────────────────

    public function exportExcel(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$from, $to] = $this->periodRange();

        $filename = 'sales-report-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.csv';

        $orders = Order::with('items')
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->get();

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Order #', 'Date', 'Customer', 'Email', 'Phone',
                'City', 'Items', 'Subtotal', 'Shipping', 'Total',
                'Status', 'Payment Status', 'Payment Method'
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->customer_email,
                    $order->customer_phone,
                    $order->city,
                    $order->items->count(),
                    $order->subtotal,
                    $order->shipping_cost,
                    $order->total,
                    $order->status,
                    $order->payment_status,
                    $order->payment_method,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(): void
    {
        // Store params in session and redirect to a dedicated controller route.
        // Livewire cannot return binary file responses directly — it tries to
        // JSON-encode the return value which corrupts PDF bytes.
        session([
            'analytics_pdf_period'   => $this->period,
            'analytics_pdf_date_from'=> $this->dateFrom,
            'analytics_pdf_date_to'  => $this->dateTo,
        ]);

        $this->redirect(route('admin.analytics.pdf'), navigate: false);
    }

    public function exportProductsCsv(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        [$from, $to] = $this->periodRange();

        $filename = 'products-report-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.csv';

        $products = OrderItem::whereBetween('created_at', [$from, $to])
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_revenue'),
                DB::raw('COUNT(DISTINCT order_id) as order_count')
            )
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('total_qty')
            ->get();

        return response()->streamDownload(function () use ($products) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Product', 'Units Sold', 'Orders', 'Revenue (৳)']);
            foreach ($products as $p) {
                fputcsv($handle, [
                    $p->product_name,
                    $p->total_qty,
                    $p->order_count,
                    number_format($p->total_revenue, 2),
                ]);
            }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updatedPeriod(): void
    {
        // Reset custom dates when switching named periods
        if ($this->period !== 'custom') {
            $this->dateFrom = null;
            $this->dateTo   = null;
        }
        $this->dispatchChartData('chartDataUpdated');
    }

    public function applyCustomRange(): void
    {
        if ($this->dateFrom && $this->dateTo) {
            $this->period = 'custom';
            $this->dispatchChartData('chartDataUpdated');
        }
    }

    // Called by Alpine on first load to avoid @js() UTF-8 encoding issues
    #[\Livewire\Attributes\On('requestChartData')]
    public function sendChartData(): void
    {
        $this->dispatchChartData('chartDataReady');
    }

    private function dispatchChartData(string $event = 'chartDataUpdated'): void
    {
        $this->dispatch($event, [
            'revenue'   => $this->sanitizeForJson($this->revenueChartData),
            'customers' => $this->sanitizeForJson($this->customerAcquisitionData),
        ]);
    }

    private function sanitizeForJson(array $data): array
    {
        array_walk_recursive($data, function (&$value) {
            if (is_string($value)) {
                $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                // Remove any bytes that are still invalid UTF-8
                $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;
            }
        });
        return $data;
    }

    public function render()
    {
        return view('livewire.admin.analytics');
    }
}
