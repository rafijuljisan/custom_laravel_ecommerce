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
    use \App\Livewire\Concerns\WithPerPage;

    protected $queryString = [
        'search'         => ['except' => ''],
        'statusFilter'   => ['except' => 'all'],
        'categoryFilter' => ['except' => ''],
        'stockFilter'    => ['except' => 'all'],
        'sortField'      => ['except' => 'created_at'],
        'sortDirection'  => ['except' => 'desc'],
    ];

    private const SORTABLE = ['name', 'base_price', 'stock_quantity', 'created_at', 'is_active'];

    public string $stockFilter = 'all';   // all | low | out | untracked
    public string $search = '';
    public array $selectedIds  = [];
    public bool  $selectAll    = false;
    public string $bulkAction  = '';
    public string $statusFilter = 'all';
    public string $categoryFilter  = '';
    public string $featuredFilter  = '';   // '' | '1' | '0'
    public string $flashSaleFilter = '';   // '' | '1'
    public string $sortField       = 'created_at';
    public string $sortDirection   = 'desc';

    // ---------------------------------------------------------------
    // Pagination reset
    // ---------------------------------------------------------------

    public function updatingSearch(): void          { $this->resetPage(); }
    public function updatingStockFilter(): void     { $this->resetPage(); }
    public function updatingStatusFilter(): void    { $this->resetPage(); }
    public function updatingCategoryFilter(): void  { $this->resetPage(); }
    public function updatingFeaturedFilter(): void  { $this->resetPage(); }
    public function updatingFlashSaleFilter(): void { $this->resetPage(); }

    // ---------------------------------------------------------------
    // Sorting
    // ---------------------------------------------------------------

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField     = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    /**
     * Used by the mobile "Sort" dropdown. Value format: "field:direction".
     */
    public function applySort(string $value): void
    {
        [$field, $direction] = array_pad(explode(':', $value, 2), 2, 'desc');

        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        $this->sortField     = $field;
        $this->sortDirection = $direction === 'asc' ? 'asc' : 'desc';
        $this->resetPage();
    }

    // ---------------------------------------------------------------
    // Shared filtered query (table + select-all)
    // ---------------------------------------------------------------

    private function filteredProductsQuery()
    {
        $field     = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'created_at';
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        return Product::with(['category', 'tags', 'images', 'media', 'variants'])
            ->when($this->search, fn ($q) =>
                $q->where(fn ($q2) => $q2
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('slug', 'like', "%{$this->search}%")
                    ->orWhereHas('category', fn ($q3) => $q3->where('name', 'like', "%{$this->search}%"))
                    ->orWhereHas('tags', fn ($q3) => $q3->where('name', 'like', "%{$this->search}%"))
                )
            )
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->stockFilter === 'low',       fn ($q) => $q->where('track_stock', true)->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold'))
            ->when($this->stockFilter === 'out',       fn ($q) => $q->where('track_stock', true)->where('stock_quantity', 0))
            ->when($this->stockFilter === 'untracked', fn ($q) => $q->where('track_stock', false))
            ->when($this->categoryFilter, fn ($q) => $q->where('category_id', $this->categoryFilter))
            ->when($this->featuredFilter !== '', fn ($q) => $q->where('is_featured', (bool) $this->featuredFilter))
            ->when($this->flashSaleFilter, fn ($q) => $q->where('is_flash_sale', true))
            ->orderBy($field, $direction);
    }

    // ---------------------------------------------------------------
    // Actions
    // ---------------------------------------------------------------

    public function delete(int $id): void
    {
        Product::findOrFail($id)->delete();
        $this->selectedIds = array_values(array_diff($this->selectedIds, [(string) $id]));
        session()->flash('success', 'Product deleted successfully!');
    }

    public function toggleActive(int $id): void
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => ! $product->is_active]);

        session()->flash('success', '"' . $product->name . '" is now ' . ($product->is_active ? 'active.' : 'inactive.'));
    }

    public function toggleFeatured(int $id): void
    {
        $product = Product::findOrFail($id);
        $product->update(['is_featured' => ! $product->is_featured]);

        session()->flash('success', '"' . $product->name . '" ' . ($product->is_featured ? 'marked as featured.' : 'removed from featured.'));
    }

    public function updatedSelectAll(bool $val): void
    {
        // Only the IDs on the current page, with the same filters as the table
        $this->selectedIds = $val
            ? $this->filteredProductsQuery()->paginate($this->perPage)->pluck('id')->map(fn ($id) => (string) $id)->toArray()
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
                      'featuredFilter', 'flashSaleFilter', 'sortField', 'sortDirection']);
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

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $lowStockCount   = Product::where('track_stock', true)->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold')->count();
        $outOfStockCount = Product::where('track_stock', true)->where('stock_quantity', 0)->count();
        $untrackedCount  = Product::where('track_stock', false)->count();

        return view('livewire.admin.products', [
            'products'        => $this->filteredProductsQuery()->paginate($this->perPage),
            'lowStockCount'   => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'untrackedCount'  => $untrackedCount,
            'totalCount'      => Product::count(),
            'publishedCount'  => Product::where('status', 'published')->count(),
            'categories'      => \App\Models\Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
