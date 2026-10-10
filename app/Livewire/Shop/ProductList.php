<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use App\Models\Product;
use App\Models\Category;
use App\Services\CartService;
use App\Livewire\Concerns\HasCartActions;

#[Title('Shop')]
class ProductList extends Component
{
    use WithPagination;
    use HasCartActions;

    #[Url] public string $q           = '';
    #[Url] public string $category    = '';
    #[Url] public string $sort        = 'latest';
    #[Url] public string $min_price   = '';
    #[Url] public string $max_price   = '';
    #[Url] public bool   $inStockOnly = false;
    #[Url] public string $minRating = '';
    #[Url] public int $perPage = 12;
    #[Url] public bool $featuredOnly = false;
    #[Url] public bool $flashOnly = false;
    #[Url] public array $selectedTags = [];
    #[Url] public bool $onSaleOnly = false;

    public function mount($slug = null): void
    {
        if ($slug) {
            $this->category = $slug;
        }
    }

    // Reset page whenever any filter changes

    public function updatingQ(): void           { $this->resetPage(); }
    public function updatingCategory(): void    { $this->resetPage(); }
    public function updatingSort(): void        { $this->resetPage(); }
    public function updatingInStockOnly(): void { $this->resetPage(); }
    public function updatingPerPage(): void     { $this->resetPage(); }
    public function updatingMinRating(): void { $this->resetPage(); }
    public function updatingFeaturedOnly(): void { $this->resetPage(); }
    public function updatingFlashOnly(): void { $this->resetPage(); }
    public function updatingSelectedTags(): void { $this->resetPage(); }
    public function updatingOnSaleOnly(): void { $this->resetPage(); }


    // addToCart() and buyNow() now provided by HasCartActions trait
    public function toggleTag(string $tag): void
    {
        in_array($tag, $this->selectedTags)
            ? $this->selectedTags = array_values(array_diff($this->selectedTags, [$tag]))
            : $this->selectedTags[] = $tag;
        $this->resetPage();
    }

    /** Reset every filter back to its default and return to page 1. */
    public function clearFilters(): void
    {
        $this->reset([
            'q', 'category', 'min_price', 'max_price', 'inStockOnly', 'featuredOnly',
            'flashOnly', 'onSaleOnly', 'minRating', 'selectedTags',
        ]);
        $this->resetPage();
    }

    public function render()
    {
        $cat = null; // declare before filters so it's available for SEO below

        $query = Product::where('is_active', true)
            ->with(['category', 'images', 'variants'])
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
                $query->where(fn ($q) => $q
                    ->whereIn('category_id', $childIds)
                    ->orWhereHas('categories', fn ($q2) => $q2->whereIn('categories.id', $childIds))
                );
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
        if ($this->minRating !== '') {
            $query->having('average_rating', '>=', (float) $this->minRating);
        }
        if ($this->featuredOnly) {
            $query->where('is_featured', true);
        }
        if ($this->flashOnly) {
            $query->activeFlashSale(); // uses your existing scope
        }
        if (!empty($this->selectedTags)) {
            $query->whereHas('tags', fn($q) =>
                $q->whereIn('name', $this->selectedTags)
            );
        }
        if ($this->onSaleOnly) {
            $query->whereNotNull('discount_price')
                ->whereColumn('discount_price', '<', 'base_price');
        }

        // ── Sort ───────────────────────────────────────────────────────────────

        match ($this->sort) {
            'price_low'  => $query->orderBy('base_price', 'asc'),
            'price_high' => $query->orderBy('base_price', 'desc'),
            'featured'   => $query->where('is_featured', true)->latest(),
            'top_rated'  => $query->orderByDesc('average_rating')->orderByDesc('review_count'),
            default      => $query->latest(),   // 'latest'
        };

        $seo = $cat
        ? \App\Services\SeoService::forCategory($cat)
        : \App\Services\SeoService::forPage(title: 'All Products');

        // Pages beyond 1 shouldn't compete with the canonical page-1 URL
        if ($this->getPage() > 1) {
            $seo['noindex'] = true;
        }

        $seo['schemas'] = [
            \App\Services\SeoService::schemaBreadcrumb(
                $cat ? [
                    ['name' => 'Home',        'url' => route('home')],
                    ['name' => $cat->name,    'url' => route('category', $cat->slug)],
                ] : [
                    ['name' => 'Home',        'url' => route('home')],
                    ['name' => 'All Products','url' => route('shop')],
                ]
            ),
        ];

        $productsCountSql = '(
            select count(distinct p.id) from products p
            left join category_product cp on cp.product_id = p.id
            where p.is_active = 1
              and (p.category_id = categories.id or cp.category_id = categories.id)
        )';

        return view('livewire.shop.product-list', [
            'products'   => $query->paginate($this->perPage),
            'categories' => Category::whereNull('parent_id')
                ->where('is_active', true)
                ->selectRaw("categories.*, {$productsCountSql} as products_count")
                ->with(['children' => fn($q) => $q
                    ->selectRaw("categories.*, {$productsCountSql} as products_count")
                ])
                ->get(),
            'allTags'    => \App\Models\Tag::orderBy('name')->get(),
            'currentCategory' => $cat,
        ])->layout('components.layouts.shop', ['seo' => $seo]);
    }
}
