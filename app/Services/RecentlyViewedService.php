<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Stores recently viewed product IDs in the session.
 * Usage:  app(RecentlyViewedService::class)->push($productId);
 *         app(RecentlyViewedService::class)->get();   // → Collection<Product>
 */
class RecentlyViewedService
{
    private const SESSION_KEY = 'recently_viewed';
    private const MAX_ITEMS   = 10;

    /**
     * Record a product visit. Keeps the list deduplicated and capped.
     */
    public function push(int $productId): void
    {
        $ids = $this->ids();

        // Remove if already present so we can re-push to the front
        $ids = $ids->reject(fn($id) => $id === $productId);
        $ids->prepend($productId);

        session()->put(self::SESSION_KEY, $ids->take(self::MAX_ITEMS)->values()->all());
    }

    /**
     * Return the stored IDs (newest first), excluding a given product ID.
     */
    public function ids(int $exclude = 0): Collection
    {
        $raw = session()->get(self::SESSION_KEY, []);
        return collect($raw)
            ->filter(fn($id) => $id !== $exclude)
            ->values();
    }

    /**
     * Return hydrated Product models, preserving session order.
     */
    public function get(int $exclude = 0, int $limit = 6): Collection
    {
        $ids = $this->ids($exclude)->take($limit);
        if ($ids->isEmpty()) return collect();

        $products = Product::where('is_active', true)
            ->whereIn('id', $ids)
            ->with('images')
            ->get()
            ->keyBy('id');

        // Preserve session order
        return $ids->map(fn($id) => $products->get($id))->filter()->values();
    }

    /**
     * Clear the entire list.
     */
    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }
}
