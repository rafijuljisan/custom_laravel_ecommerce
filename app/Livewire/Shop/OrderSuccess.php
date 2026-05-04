<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;

#[Layout('components.layouts.shop')]
#[Title('Order Confirmed')]
class OrderSuccess extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        // Only the owner can see this page
        if ($order->user_id !== auth()->id()) {
            abort(403);
        }
        $this->order = $order->load('items');
    }

    public function render()
    {
        return view('livewire.shop.order-success');
    }
}
