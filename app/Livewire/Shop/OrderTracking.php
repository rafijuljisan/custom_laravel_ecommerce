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
    public string  $orderNumber   = '';
    public ?Order  $order         = null;
    public ?string $errorMessage  = null;

    public function mount(?string $orderNumber = null): void
    {
        if ($orderNumber) {
            $this->orderNumber = $orderNumber;
            $this->track();
        }
    }

    public function track(): void
    {
        $this->validate([
            'orderNumber' => 'required|string',
        ]);

        $order = Order::with(['items', 'statusHistory', 'shippingZone'])
            ->where('order_number', $this->orderNumber)
            ->first();

        if (! $order) {
            $this->errorMessage = 'No order found with that order number.';
            $this->order        = null;
            return;
        }

        $this->order        = $order;
        $this->errorMessage = null;
    }

    public function render()
    {
        return view('livewire.shop.order-tracking');
    }
}
