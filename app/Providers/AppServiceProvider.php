<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Support\ServiceProvider;
use App\Models\Product;
use App\Models\Category;
use App\Observers\SitemapObserver;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CartService::class);
    }

    public function boot(): void
    {
        // Auto-sync removed — run manually when adding new permissions:
        // sail artisan permissions:sync

            Product::observe(SitemapObserver::class);
            Category::observe(SitemapObserver::class);
    }
}
