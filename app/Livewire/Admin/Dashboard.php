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

#[Layout('components.layouts.admin')]
#[Title('Dashboard Overview')]
class Dashboard extends Component
{
    public function render()
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();
        $thisMonth = Carbon::now()->startOfMonth();
        $lastMonthStart = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = Carbon::now()->subMonthNoOverflow()->endOfMonth();

        // Financials (Only counting 'paid' orders for revenue)
        $totalSalesToday = Order::whereDate('created_at', $today)
                                ->where('payment_status', 'paid')
                                ->sum('total');

        $totalSalesYesterday = Order::whereDate('created_at', $yesterday)
                                ->where('payment_status', 'paid')
                                ->sum('total');

        $totalSalesMonth = Order::where('created_at', '>=', $thisMonth)
                                ->where('payment_status', 'paid')
                                ->sum('total');

        $totalSalesLastMonth = Order::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                                ->where('payment_status', 'paid')
                                ->sum('total');

        $totalSalesAllTime = Order::where('payment_status', 'paid')->sum('total');

        // Sales breakdown by payment method (today / yesterday), e.g. ['cod' => 1200.00]
        $todayByMethod = Order::whereDate('created_at', $today)
                                ->where('payment_status', 'paid')
                                ->selectRaw('payment_method, SUM(total) as total')
                                ->groupBy('payment_method')
                                ->pluck('total', 'payment_method')
                                ->toArray();

        $yesterdayByMethod = Order::whereDate('created_at', $yesterday)
                                ->where('payment_status', 'paid')
                                ->selectRaw('payment_method, SUM(total) as total')
                                ->groupBy('payment_method')
                                ->pluck('total', 'payment_method')
                                ->toArray();

        // General Counts
        $pendingOrders = Order::where('status', 'pending')->count();
        $pendingOrdersValue = Order::where('status', 'pending')->sum('total');
        $activeProducts = Product::where('is_active', true)->count();
        $totalCustomers = User::where('is_admin', false)->count();

        // Low Stock Alert (Variants with 5 or fewer items)
        $lowStockCount = ProductVariant::where('stock_quantity', '<=', 5)->count();

        // Recent Data
        $recentOrders = Order::with('items')->latest()->take(6)->get();
        $recentCustomers = User::where('is_admin', false)->latest()->take(5)->get();

        // Order Status Report
        $orderReport = [
            'pending'    => $pendingOrders,
            'processing' => Order::where('status', 'processing')->count(),
            'shipped'    => Order::where('status', 'shipped')->count(),
            'delivered'  => Order::where('status', 'delivered')->count(),
            'returned'   => Order::where('status', 'returned')->count(),
            'cancelled'  => Order::where('status', 'cancelled')->count(),
            'total'      => Order::count(),
        ];

        $totalOrdersCount = $orderReport['total'];
        $ordersProcessing = $orderReport['processing'];
        $ordersDelivered  = $orderReport['delivered'];

        // Weekly Sales Chart: Saturday -> Friday of the current week
        $weekStart = Carbon::today()->startOfWeek(Carbon::SATURDAY);

        $weeklySalesLabels = [];
        $weeklySalesData   = [];
        $weeklyOrdersData  = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->copy()->addDays($i);

            $weeklySalesLabels[] = $day->format('D');

            $weeklySalesData[] = (float) Order::whereDate('created_at', $day)
                                    ->where('payment_status', 'paid')
                                    ->sum('total');

            $weeklyOrdersData[] = Order::whereDate('created_at', $day)->count();
        }

        // Best Selling Products (ranked by quantity sold, all-time)
        $bestSelling = OrderItem::selectRaw('product_name, SUM(quantity) as qty_sold')
                            ->whereNotNull('product_id')
                            ->groupBy('product_name')
                            ->orderByDesc('qty_sold')
                            ->take(5)
                            ->get();

        $bestSellingLabels = $bestSelling->pluck('product_name')->toArray();
        $bestSellingData   = $bestSelling->pluck('qty_sold')->map(fn ($v) => (int) $v)->toArray();

        return view('livewire.admin.dashboard', compact(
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
            'orderReport',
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
