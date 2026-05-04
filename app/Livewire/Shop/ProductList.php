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

    #[Url] public string $q          = '';
    #[Url] public string $category   = '';
    #[Url] public string $sort       = 'latest';
    #[Url] public string $min_price  = '';
    #[Url] public string $max_price  = '';

    public function updatingQ(): void        { $this->resetPage(); }
    public function updatingCategory(): void { $this->resetPage(); }
    public function updatingSort(): void     { $this->resetPage(); }

    public function addToCart(int $productId): void
    {
        app(CartService::class)->add($productId, 1);
        $this->dispatch('cart-updated');
        session()->flash('cart_success', 'Added to cart!');
    }

    public function render()
    {
        $query = Product::where('is_active', true)->with('category');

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
            $query->where('base_price', '>=', $this->min_price);
        }
        if ($this->max_price !== '') {
            $query->where('base_price', '<=', $this->max_price);
        }

        $query->when($this->sort === 'latest',       fn($q) => $q->latest())
              ->when($this->sort === 'price_low',    fn($q) => $q->orderBy('base_price', 'asc'))
              ->when($this->sort === 'price_high',   fn($q) => $q->orderBy('base_price', 'desc'))
              ->when($this->sort === 'featured',     fn($q) => $q->where('is_featured', true)->latest());

        return view('livewire.shop.product-list', [
            'products'   => $query->paginate(12),
            'categories' => Category::whereNull('parent_id')->where('is_active', true)->withCount('products')->get(),
        ]);
    }
}
