<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use App\Models\Product;
use App\Models\Category;
use App\Services\CartService;

#[Layout('components.layouts.shop')]
#[Title('Shop')]
class ProductList extends Component
{
    use WithPagination;

    #[Url] public string $q           = '';
    #[Url] public string $category    = '';
    #[Url] public string $sort        = 'latest';
    #[Url] public string $min_price   = '';
    #[Url] public string $max_price   = '';
    #[Url] public bool   $inStockOnly = false;

    // Reset page whenever any filter changes
    public function updatingQ(): void           { $this->resetPage(); }
    public function updatingCategory(): void    { $this->resetPage(); }
    public function updatingSort(): void        { $this->resetPage(); }
    public function updatingInStockOnly(): void { $this->resetPage(); }

    public function addToCart(int $productId): void
    {
        app(CartService::class)->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('cart_success', 'Added to cart!');
    }

    public function render()
    {
        $query = Product::where('is_active', true)
            ->with(['category', 'images'])
            ->withAvg('reviews as average_rating', 'rating')   // for top_rated sort
            ->withCount(['reviews as review_count' => fn($q) => $q->where('is_approved', true)]);

        // ── Filters ────────────────────────────────────────────────────────────

        if ($this->q) {
            $query->where(fn($q) =>
                $q->where('name', 'like', "%{$this->q}%")
                  ->orWhere('short_description', 'like', "%{$this->q}%")
            );
        }

        if ($this->category) {
            $cat = Category::where('slug', $this->category)->first();
            if ($cat) {
                $childIds = $cat->children->pluck('id')->push($cat->id);
                $query->whereIn('category_id', $childIds);
            }
        }

        if ($this->min_price !== '') {
            $query->where('base_price', '>=', (float) $this->min_price);
        }

        if ($this->max_price !== '') {
            $query->where('base_price', '<=', (float) $this->max_price);
        }

        if ($this->inStockOnly) {
            $query->where('stock_quantity', '>', 0);
        }

        // ── Sort ───────────────────────────────────────────────────────────────

        match ($this->sort) {
            'price_low'  => $query->orderBy('base_price', 'asc'),
            'price_high' => $query->orderBy('base_price', 'desc'),
            'featured'   => $query->where('is_featured', true)->latest(),
            'top_rated'  => $query->orderByDesc('average_rating')->orderByDesc('review_count'),
            default      => $query->latest(),   // 'latest'
        };

        return view('livewire.shop.product-list', [
            'products'   => $query->paginate(12),
            'categories' => Category::whereNull('parent_id')
                ->where('is_active', true)
                ->withCount('products')
                ->with(['children' => fn($q) => $q->withCount('products')])
                ->get(),
        ]);
    }
}
