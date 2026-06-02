<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use App\Models\Product;

class GlobalSearch extends Component
{
    public string $query = ''; // Unified to match the Blade file
    public array|object $results = [];

    // Automatically runs whenever the user types in the $query input
    public function updatedQuery(): void
    {
        if (strlen($this->query) > 1) {
            $this->results = Product::where('is_active', true)
                ->where(function($q) {
                    $q->where('name', 'like', '%' . $this->query . '%')
                      ->orWhereHas('category', fn($c) => $c->where('name', 'like', '%' . $this->query . '%'));
                })
                ->take(5) // Limit to 5 live results
                ->get();
        } else {
            $this->results = [];
        }
    }

    // Triggered when hitting Enter or clicking the search icon
    public function search()
    {
        if (!empty($this->query)) {
            // Adjust 'search' parameter based on what your shop controller expects
            return redirect()->route('shop', ['search' => $this->query]);
        }
    }

    public function render()
    {
        return view('livewire.shop.global-search');
    }
}
