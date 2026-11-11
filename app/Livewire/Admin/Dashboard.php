<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Layout('components.layouts.admin')]
#[Title('Dashboard Overview')]
class Dashboard extends Component
{
    /** All "today / this month / this week" logic follows Dhaka calendar days. */
    private const TZ = 'Asia/Dhaka';

    /** Orders that never produced (or no longer produce) revenue. */
    private const NON_SALE_STATUSES = ['cancelled', 'returned'];

    /**
     * Base query for "sales": every order except cancelled/returned,
     * optionally limited to a created_at range.
     */
    private function salesQuery(?Carbon $from = null, ?Carbon $to = null)
    {
        return Order::query()
            ->whereNotIn('status', self::NON_SALE_STATUSES)
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
    }

    /**
     * Converts two Dhaka calendar days (inclusive) into exact start/end
     * bounds in the app timezone.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function bounds(Carbon $startDay, Carbon $endDay): array
    {
        return Order::dhakaBounds($startDay->toDateString(), $endDay->toDateString());
    }

    private function salesTotal(Carbon $from, Carbon $to): float
    {
        return (float) $this->salesQuery($from, $to)->sum('total');
    }

    /**
     * @return array<string, float> e.g. ['cod' => 1200.0]
     */
    private function salesByMethod(Carbon $from, Carbon $to): array
    {
        return $this->salesQuery($from, $to)
            ->selectRaw('payment_method, SUM(total) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->map(fn ($v) => (float) $v)
            ->toArray();
    }

    /**
     * Single place that decides what the current user may see.
     * Queries below only run for sections the user is allowed to view,
     * so restricted data never reaches the view or the page's JavaScript.
     */
    private function can(string $action): bool
    {
        return (bool) auth()->user()?->can('dashboard.' . $action);
    }

    public function render()
    {
        $canSales     = $this->can('sales');
        $canOrders    = $this->can('orders');
        $canProducts  = $this->can('products');
        $canCustomers = $this->can('customers');
        $canVisitors  = $this->can('visitors');

        $now       = Carbon::now(self::TZ);
        $today     = $now->copy()->startOfDay();
        $yesterday = $today->copy()->subDay();

        // ── Safe defaults (used when the user lacks permission) ─────────
        $totalSalesToday = $totalSalesYesterday = $totalSalesMonth = 0.0;
        $totalSalesLastMonth = $totalSalesAllTime = 0.0;
        $todayByMethod = $yesterdayByMethod = [];

        $pendingOrders      = 0;
        $pendingOrdersValue = null;
        $statusCounts       = [];
        $totalOrdersCount   = 0;
        $ordersProcessing   = 0;
        $ordersDelivered    = 0;
        $recentOrders       = collect();

        $activeProducts    = 0;
        $lowStockCount     = 0;
        $bestSellingLabels = [];
        $bestSellingData   = [];

        $totalCustomers  = 0;
        $recentCustomers = collect();

        $weeklySalesLabels = [];
        $weeklySalesData   = [];
        $weeklyOrdersData  = [];

        // ── Sales (order value, excluding cancelled/returned) ───────────
        if ($canSales) {
            $monthStart     = $now->copy()->startOfMonth();
            $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
            $lastMonthEnd   = $lastMonthStart->copy()->endOfMonth();

            [$todayFrom, $todayTo]         = $this->bounds($today, $today);
            [$yesterdayFrom, $yesterdayTo] = $this->bounds($yesterday, $yesterday);
            [$monthFrom, $monthTo]         = $this->bounds($monthStart, $now);
            [$lastMonthFrom, $lastMonthTo] = $this->bounds($lastMonthStart, $lastMonthEnd);

            $totalSalesToday     = $this->salesTotal($todayFrom, $todayTo);
            $totalSalesYesterday = $this->salesTotal($yesterdayFrom, $yesterdayTo);
            $totalSalesMonth     = $this->salesTotal($monthFrom, $monthTo);
            $totalSalesLastMonth = $this->salesTotal($lastMonthFrom, $lastMonthTo);
            $totalSalesAllTime   = (float) $this->salesQuery()->sum('total');

            $todayByMethod     = $this->salesByMethod($todayFrom, $todayTo);
            $yesterdayByMethod = $this->salesByMethod($yesterdayFrom, $yesterdayTo);
        }

        // ── Orders ──────────────────────────────────────────────────────
        if ($canOrders) {
            $pendingOrders = Order::where('status', 'pending')->count();

            // The pending amount is a money figure, so it also needs "sales".
            if ($canSales) {
                $pendingOrdersValue = (float) Order::where('status', 'pending')->sum('total');
            }

            $recentOrders = Order::with('items')->latest()->take(6)->get();

            // Order status report: one grouped query, every status.
            $statusCounts = Order::select('status', DB::raw('count(*) as total'))
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($v) => (int) $v)
                ->toArray();

            $totalOrdersCount = array_sum($statusCounts);
            $ordersProcessing = $statusCounts['processing'] ?? 0;
            $ordersDelivered  = $statusCounts['delivered'] ?? 0;
        }

        // ── Products ────────────────────────────────────────────────────
        if ($canProducts) {
            $activeProducts = Product::where('is_active', true)->count();

            // Low Stock Alert (variants with 5 or fewer items)
            $lowStockCount = ProductVariant::where('stock_quantity', '<=', 5)->count();

            // Best selling products (by quantity, excluding cancelled/returned)
            $bestSelling = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNotIn('orders.status', self::NON_SALE_STATUSES)
                ->whereNotNull('order_items.product_id')
                ->selectRaw('order_items.product_name, SUM(order_items.quantity) as qty_sold')
                ->groupBy('order_items.product_name')
                ->orderByDesc('qty_sold')
                ->take(5)
                ->get();

            $bestSellingLabels = $bestSelling->pluck('product_name')->toArray();
            $bestSellingData   = $bestSelling->pluck('qty_sold')->map(fn ($v) => (int) $v)->toArray();
        }

        // ── Customers ───────────────────────────────────────────────────
        if ($canCustomers) {
            $totalCustomers  = User::where('is_admin', false)->count();
            $recentCustomers = User::where('is_admin', false)->latest()->take(9)->get();
        }

        // ── Weekly chart: Saturday → Friday (Dhaka), single query ───────
        if ($canSales || $canOrders) {
            $weekStart = $now->copy()->startOfWeek(Carbon::SATURDAY)->startOfDay();
            $weekEnd   = $weekStart->copy()->addDays(6);
            [$weekFrom, $weekTo] = $this->bounds($weekStart, $weekEnd);

            $salesByDay  = [];
            $ordersByDay = [];

            for ($i = 0; $i < 7; $i++) {
                $day = $weekStart->copy()->addDays($i);

                $weeklySalesLabels[]               = $day->format('D');
                $salesByDay[$day->toDateString()]  = 0.0;
                $ordersByDay[$day->toDateString()] = 0;
            }

            Order::whereBetween('created_at', [$weekFrom, $weekTo])
                ->get(['id', 'created_at', 'total', 'status'])
                ->each(function ($order) use (&$salesByDay, &$ordersByDay) {
                    $key = $order->created_at->copy()->setTimezone(self::TZ)->toDateString();

                    if (! array_key_exists($key, $ordersByDay)) {
                        return;
                    }

                    // Orders chart: every order placed that day.
                    $ordersByDay[$key]++;

                    // Sales chart: same definition as the sales cards.
                    if (! in_array($order->status, self::NON_SALE_STATUSES, true)) {
                        $salesByDay[$key] += (float) $order->total;
                    }
                });

            // Only expose the series the user is allowed to see.
            $weeklySalesData  = $canSales ? array_values($salesByDay) : [];
            $weeklyOrdersData = $canOrders ? array_values($ordersByDay) : [];
        }

        return view('livewire.admin.dashboard', compact(
            'canSales',
            'canOrders',
            'canProducts',
            'canCustomers',
            'canVisitors',
            'totalSalesToday',
            'totalSalesYesterday',
            'totalSalesMonth',
            'totalSalesLastMonth',
            'totalSalesAllTime',
            'todayByMethod',
            'yesterdayByMethod',
            'pendingOrders',
            'pendingOrdersValue',
            'activeProducts',
            'totalCustomers',
            'lowStockCount',
            'recentOrders',
            'recentCustomers',
            'statusCounts',
            'totalOrdersCount',
            'ordersProcessing',
            'ordersDelivered',
            'weeklySalesLabels',
            'weeklySalesData',
            'weeklyOrdersData',
            'bestSellingLabels',
            'bestSellingData'
        ));
    }
}
