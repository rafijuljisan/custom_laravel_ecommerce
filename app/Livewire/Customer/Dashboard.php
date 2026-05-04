<?php
namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('components.layouts.shop')]
#[Title('My Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        // Fetch the logged-in user's orders
        $orders = auth()->user()->orders()->latest()->get();

        return view('livewire.customer.dashboard', [
            'orders' => $orders
        ]);
    }
}
