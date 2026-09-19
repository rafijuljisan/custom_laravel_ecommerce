<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Manage Products')]
class Products extends Component
{
    use WithPagination;

    protected $queryString = [
        'search'         => ['except' => ''],
        'statusFilter'   => ['except' => 'all'],
        'categoryFilter' => ['except' => ''],
        'stockFilter'    => ['except' => 'all'],
        'sortBy'         => ['except' => 'latest'],
    ];
    public string $stockFilter = 'all';   // all | low | out | untracked
    public string $search = '';
    public array $selectedIds  = [];
    public bool  $selectAll    = false;
    public string $bulkAction  = '';
    public string $statusFilter = 'all';
    public string $categoryFilter  = '';
    public string $featuredFilter  = '';   // '' | '1' | '0'
    public string $flashSaleFilter = '';   // '' | '1'
    public string $sortBy          = 'latest'; // latest | oldest | name_asc | price_asc | price_desc | stock_asc

    public function delete(int $id): void
    {
        Product::findOrFail($id)->delete();
        session()->flash('success', 'Product deleted successfully!');
    }
    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStockFilter(): void
    {
        $this->resetPage();
    }
    public function updatedSelectAll(bool $val): void
    {
        // Only select IDs on the current page
        $this->selectedIds = $val
            ? Product::query()
                ->with('media')
                ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%"))
                ->when($this->stockFilter === 'low',       fn($q) => $q->where('track_stock', true)->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold'))
                ->when($this->stockFilter === 'out',       fn($q) => $q->where('track_stock', true)->where('stock_quantity', 0))
                ->when($this->stockFilter === 'untracked', fn($q) => $q->where('track_stock', false))
                ->latest()->paginate(20)->pluck('id')->map(fn($id) => (string) $id)->toArray()
            : [];
    }
    public function applyBulkAction(): void
    {
        if (empty($this->selectedIds)) return;

        match ($this->bulkAction) {
            'delete'      => Product::whereIn('id', $this->selectedIds)->delete(),
            'activate'    => Product::whereIn('id', $this->selectedIds)->update(['is_active' => true]),
            'deactivate'  => Product::whereIn('id', $this->selectedIds)->update(['is_active' => false]),
            'draft'       => Product::whereIn('id', $this->selectedIds)->update(['status' => 'draft']),
            'feature'     => Product::whereIn('id', $this->selectedIds)->update(['is_featured' => true]),
            'unfeature'   => Product::whereIn('id', $this->selectedIds)->update(['is_featured' => false]),
            default       => null,
        };

        $this->selectedIds = [];
        $this->selectAll   = false;
        $this->bulkAction  = '';
        session()->flash('success', 'Bulk action applied.');
    }
    public function resetFilters(): void
    {
        $this->reset(['search', 'stockFilter', 'statusFilter', 'categoryFilter',
                    'featuredFilter', 'flashSaleFilter', 'sortBy']);
        $this->resetPage();
    }
    public function duplicate(int $id): void
    {
        $original = Product::with(['tags', 'attributes', 'variants', 'images', 'categories', 'faqs'])->findOrFail($id);

        $copy = $original->replicate(['slug']); // exclude slug, we regenerate
        $copy->name   = $original->name . ' (Copy)';
        $copy->slug   = \Illuminate\Support\Str::slug($copy->name) . '-' . now()->timestamp;
        $copy->status = 'draft';
        $copy->is_active  = false;
        $copy->is_featured = false;
        $copy->save();

        // Sync tags
        $copy->tags()->sync($original->tags->pluck('id'));

        // Sync secondary categories (primary category_id already copied via replicate())
        $copy->categories()->sync($original->categories->pluck('id'));

        // Duplicate attributes
        foreach ($original->attributes as $attr) {
            $copy->attributes()->create($attr->only(['attribute_key', 'attribute_value', 'sort_order']));
        }

        // Duplicate variants
        foreach ($original->variants as $v) {
            $copy->variants()->create($v->only(['sku', 'attribute_name', 'attribute_value', 'price_adjustment', 'stock_quantity']));
        }

        // Duplicate FAQs (keeps faq_library_id link so library usage count stays accurate)
        foreach ($original->faqs as $faq) {
            $copy->faqs()->create($faq->only(['question', 'answer', 'faq_library_id', 'sort_order']));
        }

        // Copy images (file copy on disk)
        foreach ($original->images as $img) {
            $newPath = 'products/copy_' . now()->timestamp . '_' . basename($img->path);
            \Illuminate\Support\Facades\Storage::disk($img->disk)->copy($img->path, $newPath);
            $copy->images()->create([
                'path'       => $newPath,
                'disk'       => $img->disk,
                'alt_text'   => $img->alt_text,
                'sort_order' => $img->sort_order,
                'is_primary' => $img->is_primary,
            ]);
        }

        session()->flash('success', "Product duplicated as draft. Edit it before publishing.");
        redirect()->route('admin.products.edit', $copy->id);
    }

    public function render()
    {
        $query = Product::with(['category', 'tags', 'images', 'media']); // ← remove ->latest() here

        $query->when($this->search, fn($q) =>
            $q->where(fn($q2) => $q2
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('slug', 'like', "%{$this->search}%")
                ->orWhereHas('category', fn($q3) => $q3->where('name', 'like', "%{$this->search}%"))
                ->orWhereHas('tags', fn($q3) => $q3->where('name', 'like', "%{$this->search}%"))
            )
        );
        $query->when($this->statusFilter !== 'all', fn($q) => $q->where('status', $this->statusFilter));
        $query->when($this->stockFilter === 'low',       fn($q) => $q->where('track_stock', true)->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold'));
        $query->when($this->stockFilter === 'out',       fn($q) => $q->where('track_stock', true)->where('stock_quantity', 0));
        $query->when($this->stockFilter === 'untracked', fn($q) => $q->where('track_stock', false));
        $query->when($this->categoryFilter, fn($q) => $q->where('category_id', $this->categoryFilter));
        $query->when($this->featuredFilter !== '', fn($q) => $q->where('is_featured', (bool) $this->featuredFilter));
        $query->when($this->flashSaleFilter, fn($q) => $q->where('is_flash_sale', true));

        // ← use if/else so $query is actually mutated
        match ($this->sortBy) {
            'oldest'     => $query->oldest(),
            'name_asc'   => $query->orderBy('name'),
            'price_asc'  => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            'stock_asc'  => $query->orderBy('stock_quantity'),
            default      => $query->latest(),
        };

        $lowStockCount    = Product::where('track_stock', true)->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold')->count();
        $outOfStockCount  = Product::where('track_stock', true)->where('stock_quantity', 0)->count();
        $untrackedCount   = Product::where('track_stock', false)->count();

        return view('livewire.admin.products', [
            'products'        => $query->paginate(20),
            'lowStockCount'   => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'untrackedCount'  => $untrackedCount,
            'categories'      => \App\Models\Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
