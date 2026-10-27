<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class GlobalSearch extends Component
{
    public string $query       = '';
    public bool   $open        = false;
    public int    $highlighted = 0; // keyboard nav index across all flat results

    public function updatedQuery(): void
    {
        $this->open        = strlen($this->query) >= 2;
        $this->highlighted = 0;
    }

    public function clear(): void
    {
        $this->query       = '';
        $this->open        = false;
        $this->highlighted = 0;
    }

    public function render()
    {
        $results = ['orders' => collect(), 'products' => collect(), 'customers' => collect()];

        if (strlen($this->query) >= 2) {
            $q = trim($this->query);

            $results['orders'] = Order::query()
                ->where(function ($sub) use ($q) {
                    $sub->where('order_number',    'like', "%{$q}%")
                        ->orWhere('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_email','like', "%{$q}%")
                        ->orWhere('customer_phone','like', "%{$q}%")
                        ->orWhere('consignment_id','like', "%{$q}%")
                        ->orWhere('tracking_number','like', "%{$q}%");

                    // Order ID: exact match only, and only when the input is purely numeric.
                    if (ctype_digit($q)) {
                        $sub->orWhere('id', (int) $q);
                    }
                })
                ->latest()
                ->take(5)
                ->get();

            $results['products'] = Product::query()
                ->where(fn($sub) => $sub
                    ->where('name', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhereHas('category', fn($c) => $c->where('name', 'like', "%{$q}%"))
                    ->orWhereHas('tags',     fn($t) => $t->where('name', 'like', "%{$q}%"))
                )
                ->with(['images', 'category'])
                ->take(5)
                ->get();

            $results['customers'] = User::query()
                ->where('is_admin', false)               // ← use your actual admin flag
                ->withCount('orders')
                ->where(fn($sub) => $sub
                    ->where('name',  'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                )
                ->take(5)
                ->get();
        }

        // Build a flat index so the blade can assign sequential keyboard-nav indices
        $totalResults =
            $results['orders']->count() +
            $results['products']->count() +
            $results['customers']->count();

        return view('livewire.admin.global-search', compact('results', 'totalResults'));
    }
}
