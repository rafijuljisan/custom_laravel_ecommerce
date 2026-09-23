<?php

namespace App\Providers;

use App\Services\CartService;
use Illuminate\Support\ServiceProvider;
use App\Models\Product;
use App\Models\Category;
use App\Observers\SitemapObserver;
use Illuminate\Support\Facades\Gate;
use App\Models\Order;
use App\Observers\OrderFinanceObserver;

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

        // Finance: capture stock cost when a parcel leaves; block deleting costed orders.
        Order::observe(OrderFinanceObserver::class);

        // Finance: every morning, turn due recurring templates into PENDING expenses.
        $this->app->booted(function () {
            $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                ->command('finance:generate-recurring')
                ->dailyAt('06:00')
                ->withoutOverlapping();
        });

        // Finance: users flagged is_admin (super admin) pass every finance_* check.
        // Scoped to finance abilities so existing gates are unaffected.
        Gate::before(function ($user, string $ability) {
            if (str_starts_with($ability, 'finance_') && $user->is_admin) {
                return true;
            }

            return null;
        });
    }
}
