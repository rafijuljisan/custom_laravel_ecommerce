<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class GlobalSearch extends Component
{
    public string $query  = '';
    public bool   $open   = false;

    public function updatedQuery(): void
    {
        $this->open = strlen($this->query) >= 2;
    }

    public function clear(): void
    {
        $this->query = '';
        $this->open  = false;
    }

    public function render()
    {
        $results = ['orders' => [], 'products' => [], 'customers' => []];

        if (strlen($this->query) >= 2) {
            $results['orders'] = Order::where('order_number', 'like', "%{$this->query}%")
                ->orWhere('customer_name', 'like', "%{$this->query}%")
                ->latest()->take(4)->get();

            $results['products'] = Product::where('name', 'like', "%{$this->query}%")
                ->take(4)->get();

            $results['customers'] = User::where('name', 'like', "%{$this->query}%")
                ->orWhere('email', 'like', "%{$this->query}%")
                ->take(4)->get();
        }

        return view('livewire.admin.global-search', compact('results'));
    }
}
