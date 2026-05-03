<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;
use App\Models\Product;

#[Layout('components.layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'totalSalesToday'  => Order::whereDate('created_at', today())
                                    ->where('payment_status', 'paid')
                                    ->sum('total'),
            'pendingOrders'    => Order::where('status', 'pending')->count(),
            'activeProducts'   => Product::where('is_active', true)->count(),
            'totalOrders'      => Order::count(),
        ]);
    }
}
