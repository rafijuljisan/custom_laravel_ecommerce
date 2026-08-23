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
        // Purchase event is fired server-side at order placement (Checkout /
        // QuickCheckout) so it isn't lost if this page never loads. Nothing to
        // do here — trackPurchase() itself guards against duplicate sends.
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
