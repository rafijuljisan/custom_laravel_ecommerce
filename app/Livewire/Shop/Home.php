<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Services\CartService;

#[Layout('components.layouts.shop')]
#[Title('Home')]
class Home extends Component
{
    public function addToCart(int $productId): void
    {
        app(CartService::class)->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('cart_success', 'Added to cart!');
    }

    public function render()
    {
        $seo = \App\Services\SeoService::forPage(
            title:       'Home',
            description: \App\Models\Setting::get('seo_home_description'),
        );
        $seo['schemas'] = [
            \App\Services\SeoService::schemaOrganization(),
            \App\Services\SeoService::schemaWebSite(),
            \App\Services\SeoService::schemaBreadcrumb([
                ['name' => 'Home', 'url' => route('home')],
            ]),
        ];

        return view('livewire.shop.home', [
            'banners'    => Banner::where('is_active', true)->orderBy('sort_order')->get(),
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->withCount('products')->with(['children' => fn($q) => $q->withCount('products')])->get(),
            'featured'   => Product::where('is_active', true)->where('is_featured', true)->with('category')->latest()->take(10)->get(),
            'newest'     => Product::where('is_active', true)->with('category')->latest()->take(10)->get(),
        ])->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
