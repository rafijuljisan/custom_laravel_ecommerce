<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use App\Models\Product;
use Livewire\WithPagination;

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

        $seo = \App\Services\SeoService::forPage(
            title: 'Flash Sale — Limited Time Offers',
            description: 'Grab huge discounts before time runs out. Shop our flash sale deals now.'
        );
        $seo['schemas'] = [
            \App\Services\SeoService::schemaBreadcrumb([
                ['name' => 'Home', 'url' => route('home')],
                ['name' => 'Flash Sale', 'url' => route('flash-sale')],
            ]),
        ];

        return view('livewire.shop.flash-sale', [
            'products' => $query->paginate(20),
            'endsAt'   => Product::activeFlashSale()->min('flash_ends_at'),
        ])->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
