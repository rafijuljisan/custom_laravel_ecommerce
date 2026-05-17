<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Notifications\OrderShippedNotification;
use App\Notifications\OrderDeliveredNotification;
use Illuminate\Support\Facades\Notification;
use App\Services\FraudCheckService;
use App\Services\CourierService;

#[Layout('components.layouts.admin')]
#[Title('Manage Orders')]
class Orders extends Component
{
    use WithPagination;

    public string $search        = '';
    public string $statusFilter  = '';
    public ?int   $viewingOrder  = null;

    // Customer / address edit fields
    public $edit_name    = '';
    public $edit_email   = '';
    public $edit_phone   = '';
    public $edit_address = '';
    public $edit_city    = '';
    public $edit_postal  = '';

    // Tracking fields
    public string $edit_tracking_number = '';
    public string $edit_tracking_url    = '';

    // Bulk selection
    public array  $selectedOrders = [];
    public bool   $selectAll      = false;
    public string $bulkStatus     = '';
    public string $selectedCourier = 'steadfast';

    // ---------------------------------------------------------------
    // Pagination reset
    // ---------------------------------------------------------------

    public function updatingSearch(): void       { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }

    // ---------------------------------------------------------------
    // Bulk selection
    // ---------------------------------------------------------------

    public function updatedSelectAll(bool $value): void
    {
        $this->selectedOrders = $value ? $this->getCurrentPageOrderIds() : [];
    }

    private function getCurrentPageOrderIds(): array
    {
        return Order::when($this->search, fn($q) =>
                $q->where('order_number', 'like', "%{$this->search}%")
                  ->orWhere('customer_name', 'like', "%{$this->search}%")
                  ->orWhere('customer_email', 'like', "%{$this->search}%")
            )
            ->when($this->statusFilter, fn($q) =>
                $q->where('status', $this->statusFilter)
            )
            ->latest()
            ->paginate(10)
            ->pluck('id')
            ->toArray();
    }

    public function applyBulkStatus(): void
    {
        if (! $this->bulkStatus || empty($this->selectedOrders)) {
            session()->flash('error', 'Select orders and a status first.');
            return;
        }

        $orders = Order::whereIn('id', $this->selectedOrders)->get();

        foreach ($orders as $order) {
            $order->update(['status' => $this->bulkStatus]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $this->bulkStatus,
                'note'       => 'Bulk status update by admin',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order, $this->bulkStatus);
        }

        $count = count($this->selectedOrders);
        $this->selectedOrders = [];
        $this->selectAll      = false;
        $this->bulkStatus     = '';

        session()->flash('success', "{$count} orders updated to {$this->bulkStatus}.");
    }

    // ---------------------------------------------------------------
    // Individual status update
    // ---------------------------------------------------------------

    public function updateStatus(int $orderId, string $status): void
    {
        $order = Order::findOrFail($orderId);
        $order->update(['status' => $status]);

        OrderStatusHistory::create([
            'order_id'   => $orderId,
            'status'     => $status,
            'note'       => 'Status updated by admin',
            'created_at' => now(),
        ]);

        $this->sendStatusNotification($order, $status);

        // If admin marks order as shipped and a tracking number exists,
        // refresh the modal fields so the view is up to date.
        if ($this->viewingOrder === $orderId) {
            $this->edit_tracking_number = $order->tracking_number ?? '';
            $this->edit_tracking_url    = $order->tracking_url    ?? '';
        }

        session()->flash('success', 'Order status updated.');
    }

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        Order::findOrFail($orderId)->update(['payment_status' => $status]);
        session()->flash('success', 'Payment status updated.');
    }

    // ---------------------------------------------------------------
    // View / Edit modal
    // ---------------------------------------------------------------

    public function viewOrder(int $id): void
    {
        $order = Order::findOrFail($id);
        $this->viewingOrder = $id;

        $this->edit_name    = $order->customer_name;
        $this->edit_email   = $order->customer_email;
        $this->edit_phone   = $order->customer_phone;
        $this->edit_address = $order->shipping_address;
        $this->edit_city    = $order->city;
        $this->edit_postal  = $order->postal_code;

        // Tracking
        $this->edit_tracking_number = $order->tracking_number ?? '';
        $this->edit_tracking_url    = $order->tracking_url    ?? '';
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

        Order::findOrFail($this->viewingOrder)->update([
            'customer_name'    => $this->edit_name,
            'customer_email'   => $this->edit_email,
            'customer_phone'   => $this->edit_phone,
            'shipping_address' => $this->edit_address,
            'city'             => $this->edit_city,
            'postal_code'      => $this->edit_postal,
        ]);

        session()->flash('success', 'Order details updated successfully.');
    }

    // ---------------------------------------------------------------
    // Tracking number update (dedicated save button in modal)
    // ---------------------------------------------------------------

    public function updateTracking(): void
    {
        $this->validate([
            'edit_tracking_number' => 'nullable|string|max:100',
            'edit_tracking_url'    => 'nullable|url|max:500',
        ]);

        $order = Order::findOrFail($this->viewingOrder);

        $order->update([
            'tracking_number' => $this->edit_tracking_number ?: null,
            'tracking_url'    => $this->edit_tracking_url    ?: null,
        ]);

        // Auto-advance status to 'shipped' if not already shipped/delivered/cancelled
        // and a tracking number was just added.
        if (
            $this->edit_tracking_number &&
            ! in_array($order->status, ['shipped', 'delivered', 'cancelled'])
        ) {
            $order->update(['status' => 'shipped']);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'shipped',
                'note'       => 'Marked as shipped after tracking number added by admin',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), 'shipped');
        }

        session()->flash('success', 'Tracking information saved.');
    }

    public function closeOrder(): void
    {
        $this->viewingOrder = null;
        $this->reset([
            'edit_name', 'edit_email', 'edit_phone',
            'edit_address', 'edit_city', 'edit_postal',
            'edit_tracking_number', 'edit_tracking_url',
        ]);
    }
    // ---------------------------------------------------------------
    // Fraud Check (on-demand from admin panel)
    // ---------------------------------------------------------------

    public function runFraudCheck(int $orderId): void
    {
        $order  = Order::findOrFail($orderId);
        $result = app(FraudCheckService::class)->check($order->customer_phone);

        $order->update([
            'fraud_status'     => $result['status'],
            'fraud_score'      => $result['score'],
            'fraud_data'       => $result['raw'],
            'fraud_checked_at' => now(),
        ]);

        session()->flash('success', 'Fraud check completed: ' . ucfirst($result['status'] ?? 'unknown'));
    }
    // ---------------------------------------------------------------
    // Courier booking
    // ---------------------------------------------------------------

    public function bookShipment(int $orderId): void
    {
        $order = Order::with('items')->findOrFail($orderId);

        try {
            $result = app(CourierService::class)->book($order, $this->selectedCourier);

            $order->update([
                'courier'         => $result['courier'],
                'consignment_id'  => $result['consignment_id'],
                'tracking_number' => $result['tracking_number'],
                'tracking_url'    => $result['tracking_url'] ?? null,
                'courier_status'  => $result['courier_status'] ?? null,
                'status'          => 'processing',
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'processing',
                'note'       => ucfirst($result['courier']) . ' shipment booked. Consignment: ' . $result['consignment_id'],
                'created_at' => now(),
            ]);

            if ($this->viewingOrder === $orderId) {
                $this->edit_tracking_number = $result['tracking_number'];
                $this->edit_tracking_url    = $result['tracking_url'] ?? '';
            }

            session()->flash('success', ucfirst($result['courier']) . ' booked ✓ Tracking: ' . $result['tracking_number']);

        } catch (\Throwable $e) {
            Log::error('Courier booking failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Booking failed: ' . $e->getMessage());
        }
    }

    public function syncCourierStatus(int $orderId): void
    {
        $order  = Order::findOrFail($orderId);
        $status = app(CourierService::class)->syncStatus($order);

        if ($status) {
            $order->update(['courier_status' => $status]);
            session()->flash('success', 'Courier status synced: ' . $status);
        } else {
            session()->flash('error', 'Could not fetch courier status.');
        }
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function sendStatusNotification(Order $order, string $status): void
    {
        if (! $order->customer_email) return;

        $notificationClass = match($status) {
            'shipped'   => OrderShippedNotification::class,
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if ($notificationClass) {
            Notification::route('mail', $order->customer_email)
                ->notify(new $notificationClass($order));
        }
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $orders = Order::with(['items', 'shippingZone'])
            ->when($this->search, fn($q) =>
                $q->where(fn($q2) =>                            // ← wrap in group
                    $q2->where('order_number',    'like', "%{$this->search}%")
                    ->orWhere('customer_name', 'like', "%{$this->search}%")
                    ->orWhere('customer_email','like', "%{$this->search}%")
                    ->orWhere('customer_phone','like', "%{$this->search}%")
                )
            )
            ->when($this->statusFilter, fn($q) =>
                $q->where('status', $this->statusFilter)
            )
            ->latest()
            ->paginate(10);

        $selectedOrder = $this->viewingOrder
            ? Order::with('items.product', 'statusHistory', 'shippingZone')->find($this->viewingOrder)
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
