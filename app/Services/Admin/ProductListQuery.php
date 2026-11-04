<?php

namespace App\Services\Admin;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductListQuery
{
    public const SORTABLE = ['name', 'base_price', 'stock_quantity', 'created_at', 'is_active'];

    /**
     * Build the filtered + sorted product query.
     *
     * Supported filter keys: search, status, stock, category_id,
     * featured ('0'|'1'|null), flash_sale (bool), sort, direction.
     */
    public function build(array $filters): Builder
    {
        $search   = trim((string) ($filters['search'] ?? ''));
        $status   = $filters['status'] ?? 'all';
        $stock    = $filters['stock'] ?? 'all';
        $featured = $filters['featured'] ?? null;
        $sort     = in_array($filters['sort'] ?? null, self::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $dir      = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return Product::query()
            ->when($search !== '', fn (Builder $q) =>
                $q->where(fn (Builder $q2) => $q2
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('category', fn ($q3) => $q3->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('tags', fn ($q3) => $q3->where('name', 'like', "%{$search}%"))
                )
            )
            ->when($status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->when($stock === 'low', fn (Builder $q) => $q
                ->where('track_stock', true)
                ->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold'))
            ->when($stock === 'out', fn (Builder $q) => $q
                ->where('track_stock', true)
                ->where('stock_quantity', 0))
            ->when($stock === 'untracked', fn (Builder $q) => $q->where('track_stock', false))
            ->when(! empty($filters['category_id']), fn (Builder $q) => $q->where('category_id', $filters['category_id']))
            ->when($featured !== null && $featured !== '', fn (Builder $q) => $q->where('is_featured', (bool) $featured))
            ->when(! empty($filters['flash_sale']), fn (Builder $q) => $q->where('is_flash_sale', true))
            ->orderBy($sort, $dir)
            ->orderByDesc('id'); // stable ordering across pages
    }

    /**
     * Counts for the stat chips (same definitions as the Livewire page).
     */
    public function counts(): array
    {
        return [
            'total'     => Product::count(),
            'published' => Product::where('status', 'published')->count(),
            'low'       => Product::where('track_stock', true)
                ->whereRaw('stock_quantity > 0 AND stock_quantity <= low_stock_threshold')
                ->count(),
            'out'       => Product::where('track_stock', true)->where('stock_quantity', 0)->count(),
            'untracked' => Product::where('track_stock', false)->count(),
        ];
    }
}
