<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;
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
        $thisMonth = Carbon::now()->startOfMonth();

        // Financials (Only counting 'paid' orders for revenue)
        $totalSalesToday = Order::whereDate('created_at', $today)
                                ->where('payment_status', 'paid')
                                ->sum('total');

        $totalSalesMonth = Order::where('created_at', '>=', $thisMonth)
                                ->where('payment_status', 'paid')
                                ->sum('total');

        // General Counts
        $pendingOrders = Order::where('status', 'pending')->count();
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
            'cancelled'  => Order::where('status', 'cancelled')->count(),
            'total'      => Order::count(),
        ];

        return view('livewire.admin.dashboard', compact(
            'totalSalesToday',
            'totalSalesMonth',
            'pendingOrders',
            'activeProducts',
            'totalCustomers',
            'lowStockCount',
            'recentOrders',
            'recentCustomers',
            'orderReport'
        ));
    }
}
