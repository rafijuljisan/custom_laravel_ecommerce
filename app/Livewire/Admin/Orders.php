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

    public string $search = '';
    public string $statusFilter = '';
    public ?int $viewingOrder = null;

    // Edit state fields
    public $edit_name = '';
    public $edit_email = '';
    public $edit_phone = '';
    public $edit_address = '';
    public $edit_city = '';
    public $edit_postal = '';

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }

    public function updateStatus(int $orderId, string $status): void
    {
        Order::findOrFail($orderId)->update(['status' => $status]);
        session()->flash('success', "Order status updated.");
    }

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        Order::findOrFail($orderId)->update(['payment_status' => $status]);
        session()->flash('success', "Payment status updated.");
    }

    public function viewOrder(int $id): void
    {
        $order = Order::findOrFail($id);
        $this->viewingOrder = $id;

        // Populate edit fields
        $this->edit_name = $order->customer_name;
        $this->edit_email = $order->customer_email;
        $this->edit_phone = $order->customer_phone;
        $this->edit_address = $order->shipping_address;
        $this->edit_city = $order->city;
        $this->edit_postal = $order->postal_code;
    }

    public function updateOrderDetails(): void
    {
        $this->validate([
            'edit_name'    => 'required|string|max:255',
            'edit_email'   => 'required|email|max:255',
            'edit_phone'   => 'nullable|string|max:20',
            'edit_address' => 'required|string',
            'edit_city'    => 'required|string|max:100',
        ]);

        $order = Order::findOrFail($this->viewingOrder);

        $order->update([
            'customer_name'    => $this->edit_name,
            'customer_email'   => $this->edit_email,
            'customer_phone'   => $this->edit_phone,
            'shipping_address' => $this->edit_address,
            'city'             => $this->edit_city,
            'postal_code'      => $this->edit_postal,
        ]);

        session()->flash('success', "Order details updated successfully.");
    }

    public function closeOrder(): void
    {
        $this->viewingOrder = null;
        $this->reset(['edit_name', 'edit_email', 'edit_phone', 'edit_address', 'edit_city', 'edit_postal']);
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
