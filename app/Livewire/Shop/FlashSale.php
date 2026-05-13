<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('components.layouts.shop')]
class FlashSale extends Component
{
    use WithPagination;

    public string $sort = 'ending_soon';

    public function render()
    {
        $query = Product::with(['images', 'category'])
            ->activeFlashSale()
            ->where('is_active', true);

        match($this->sort) {
            'ending_soon' => $query->orderBy('flash_ends_at', 'asc'),
            'price_low'   => $query->orderBy('flash_price', 'asc'),
            'price_high'  => $query->orderBy('flash_price', 'desc'),
            default       => $query->latest(),
        };

        return view('livewire.shop.flash-sale', [
            'products'   => $query->paginate(20),
            'endsAt'     => Product::activeFlashSale()->min('flash_ends_at'),
        ]);
    }
}
