<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use App\Models\Product;

class GlobalSearch extends Component
{
    public string $searchQuery = '';
    public array|object $results = [];

    public function updatedSearchQuery(): void
    {
        if (strlen($this->searchQuery) > 1) {
            $this->results = Product::where('is_active', true)
                ->where(function($q) {
                    $q->where('name', 'like', '%' . $this->searchQuery . '%')
                      ->orWhereHas('category', fn($c) => $c->where('name', 'like', '%' . $this->searchQuery . '%'));
                })
                ->take(5) // Limit to 5 live results
                ->get();
        } else {
            $this->results = [];
        }
    }

    public function submitSearch()
    {
        if (!empty($this->searchQuery)) {
            return redirect()->route('shop', ['q' => $this->searchQuery]);
        }
    }

    public function render()
    {
        return view('livewire.shop.global-search');
    }
}
