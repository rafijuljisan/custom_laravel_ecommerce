<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\Order;

#[Layout('components.layouts.admin')]
#[Title('Manage Orders')]
class Orders extends Component
{
    use WithPagination;

    public string $search       = '';
    public string $statusFilter = '';
    public ?int   $viewingOrder = null;

    public function updatingSearch(): void    { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }

    public function updateStatus(int $orderId, string $status): void
    {
        $order = Order::findOrFail($orderId);
        $order->update(['status' => $status]);
        session()->flash('success', "Order #{$order->order_number} status updated to {$status}.");
    }

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        $order = Order::findOrFail($orderId);
        $order->update(['payment_status' => $status]);
        session()->flash('success', "Payment status updated.");
    }

    public function viewOrder(int $id): void
    {
        $this->viewingOrder = $id;
    }

    public function closeOrder(): void
    {
        $this->viewingOrder = null;
    }

    public function render()
    {
        $orders = Order::with(['items'])
            ->when($this->search, fn($q) =>
                $q->where('order_number', 'like', "%{$this->search}%")
                  ->orWhere('customer_name', 'like', "%{$this->search}%")
                  ->orWhere('customer_email', 'like', "%{$this->search}%")
            )
            ->when($this->statusFilter, fn($q) =>
                $q->where('status', $this->statusFilter)
            )
            ->latest()
            ->paginate(10);

        $selectedOrder = $this->viewingOrder
            ? Order::with('items.product')->find($this->viewingOrder)
            : null;

        return view('livewire.admin.orders', [
            'orders'        => $orders,
            'selectedOrder' => $selectedOrder,
            'stats' => [
                'total'      => Order::count(),
                'pending'    => Order::where('status', 'pending')->count(),
                'processing' => Order::where('status', 'processing')->count(),
                'delivered'  => Order::where('status', 'delivered')->count(),
            ],
        ]);
    }
}
