<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;

#[Layout('components.layouts.shop')]
#[Title('Track Your Order')]
class OrderTracking extends Component
{
    public string  $searchType    = 'order_number'; // 'order_number' | 'phone'
    public string  $orderNumber   = '';
    public string  $phone         = '';

    public ?Order  $order         = null;           // single order (order_number search, or phone search narrowed to one)
    public $orders                = null;            // collection of orders (phone search, multiple results)

    public ?string $errorMessage  = null;

    public function mount(?string $orderNumber = null): void
    {
        if ($orderNumber) {
            $this->orderNumber = $orderNumber;
            $this->searchType  = 'order_number';
            $this->track();
        }
    }

    public function updatedSearchType(): void
    {
        // Reset state when switching tabs so stale results don't linger
        $this->order        = null;
        $this->orders       = null;
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function track(): void
    {
        $this->order  = null;
        $this->orders = null;
        $this->errorMessage = null;

        if ($this->searchType === 'phone') {
            $this->validate([
                'phone' => 'required|string|min:6|max:20',
            ]);

            $normalized = $this->normalizePhone($this->phone);

            $orders = Order::with(['items.product', 'statusHistory', 'shippingZone'])
                ->whereRaw(
                    "REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', '') LIKE ?",
                    ['%' . $normalized . '%']
                )
                ->latest()
                ->get();

            if ($orders->isEmpty()) {
                $this->errorMessage = 'No orders found with that phone number.';
                return;
            }

            if ($orders->count() === 1) {
                $this->order = $orders->first();
            } else {
                $this->orders = $orders;
            }

            return;
        }

        // Default: search by order number
        $this->validate([
            'orderNumber' => 'required|string',
        ]);

        $order = Order::with(['items.product', 'statusHistory', 'shippingZone'])
            ->where('order_number', $this->orderNumber)
            ->first();

        if (! $order) {
            $this->errorMessage = 'No order found with that order number.';
            return;
        }

        $this->order = $order;
    }

    /**
     * Select a specific order from the multi-result phone search list.
     */
    public function selectOrder(int $orderId): void
    {
        $this->orders = null;
        $this->order = Order::with(['items.product', 'statusHistory', 'shippingZone'])->find($orderId);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        // Normalize country code variants: 8801XXXXXXXXX -> 01XXXXXXXXX
        if (str_starts_with($digits, '880')) {
            $digits = '0' . substr($digits, 3);
        }

        return $digits;
    }

    public function render()
    {
        return view('livewire.shop.order-tracking');
    }
}
