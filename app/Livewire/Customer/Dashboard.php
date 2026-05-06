<?php

namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;

#[Layout('components.layouts.shop')]
#[Title('My Dashboard')]
class Dashboard extends Component
{
    public ?int $expandedOrderId = null;

    public function toggleOrder(int $id): void
    {
        $this->expandedOrderId = $this->expandedOrderId === $id ? null : $id;
    }

    public function render()
    {
        $orders = auth()->user()
            ->orders()
            ->with(['items', 'shippingZone', 'statusHistory'])
            ->latest()
            ->get();

        return view('livewire.customer.dashboard', [
            'orders' => $orders,
        ]);
    }
}
