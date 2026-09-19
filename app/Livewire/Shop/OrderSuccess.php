<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Models\Order;

#[Title('Order Confirmed')]
class OrderSuccess extends Component
{
    public Order $order;

    public function mount(Order $order): void
    {
        // Check if user is authenticated
        if (auth()->check()) {
            // Logged-in user must own the order
            if ($order->user_id !== auth()->id()) {
                abort(403, 'Unauthorized.');
            }
        } else {
            // Guest must have the correct order ID in their active session
            if (session('guest_order_id') !== $order->id) {
                abort(403, 'Unauthorized or session expired.');
            }
        }

        $this->order = $order->load('items');
        // Purchase is NOT sent here or at order placement. It is sent only when
        // an admin confirms the order (AnalyticsService::trackPurchase()).
    }

    public function render()
    {
        $seo = \App\Services\SeoService::forPage(
            title: 'Order Confirmation',
            noindex: true
        );

        return view('livewire.shop.order-success')
            ->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
