<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use App\Services\CartService;
use Livewire\Attributes\On;

class CartCount extends Component
{
    #[On('cart-updated')]
    public function render()
    {
        $count = app(CartService::class)->count();
        return view('livewire.shop.cart-count', compact('count'));
    }
}
