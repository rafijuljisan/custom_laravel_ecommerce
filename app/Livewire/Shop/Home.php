<?php
namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Livewire\Concerns\HasCartActions;

#[Title('Home')]
class Home extends Component
{
    use HasCartActions;
    public function addToCart(int $productId): void
    {
        app(CartService::class)->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('cart_success', 'Added to cart!');
    }

    /**
     * Extra data used only by the Ocean Caravan home page.
     * Returns [] for every other theme so they run no additional queries.
     */
    private function caravanData(): array
    {
        if (Setting::get('store_theme', 'indigo') !== 'caravan') {
            return [];
        }

        return [
            'flashProducts' => Product::with(['images', 'category'])
                ->activeFlashSale()
                ->where('is_active', true)
                ->take(10)
                ->get(),

            'reviews' => ProductReview::where('is_approved', true)
                ->where('rating', '>=', 4)
                ->whereNotNull('body')
                ->where('body', '!=', '')
                ->latest()
                ->take(3)
                ->get(),

            // `is_active ?? true` keeps this working whether or not the column exists.
            'zones' => ShippingZone::orderBy('base_charge')
                ->get()
                ->filter(fn ($zone) => $zone->is_active ?? true)
                ->values(),
        ];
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
            ...$this->caravanData(),
        ])->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
