<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Services\CartService;

class QuickCheckoutButton extends Component
{
    #[On('cart-updated')]
    #[On('quick-order-placed')]
    public function refresh(): void
    {
        // no-op — presence of the listener triggers a re-render
    }

    public function render()
    {
        $count    = app(CartService::class)->count();
        $subtotal = app(CartService::class)->subtotal();

        return view('livewire.shop.quick-checkout-button', compact('count', 'subtotal'));
    }
}
