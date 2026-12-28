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

        // Ad platforms: Shipped / Delivered / Returning / Returned custom events.
        Order::observe(\App\Observers\OrderTrackingObserver::class);
        Order::observe(\App\Observers\OrderSmsObserver::class);

        // Finance: every morning, turn due recurring templates into PENDING expenses.
        $this->app->booted(function () {
            $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                ->command('finance:generate-recurring')
                ->dailyAt('06:00')
                ->withoutOverlapping();
        });

        // Super admins (is_admin) bypass every permission check app-wide — this
        // covers Gate::authorize(), route `can:` middleware, Blade @can, and
        // policies. Previously scoped to finance_* only, which left the new
        // per-route `can:dashboard.view` / `can:orders.view` etc. middleware
        // unable to recognize super admins who hold no explicit Spatie
        // permissions. Returning null (not false) for non-admins lets Spatie's
        // own permission check proceed normally instead of denying everyone.
        Gate::before(function ($user, string $ability) {
            return $user->is_admin ? true : null;
        });
    }
}
