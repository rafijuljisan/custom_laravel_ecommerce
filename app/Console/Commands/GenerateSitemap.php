<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate the sitemap';

    public function handle()
    {
        $sitemap = Sitemap::create();

        // Static pages
        $sitemap->add(Url::create('/')->setPriority(1.0)->setChangeFrequency('daily'));
        $sitemap->add(Url::create('/cart')->setPriority(0.5));
        $sitemap->add(Url::create('/about-us')->setPriority(0.6));
        $sitemap->add(Url::create('/contact-us')->setPriority(0.6));
        $sitemap->add(Url::create('/privacy-policy')->setPriority(0.4));
        $sitemap->add(Url::create('/return-policy')->setPriority(0.4));
        $sitemap->add(Url::create('/shipping-policy')->setPriority(0.4));
        $sitemap->add(Url::create('/terms-conditions')->setPriority(0.4));

        // Categories
        Category::where('is_active', true)->each(function (Category $category) use ($sitemap) {
            $sitemap->add(
                Url::create("/category/{$category->slug}")
                    ->setPriority(0.8)
                    ->setChangeFrequency('weekly')
                    ->setLastModificationDate($category->updated_at)
            );
        });

        // Products
        Product::where('is_active', true)->each(function (Product $product) use ($sitemap) {
            $sitemap->add(
                Url::create("/product/{$product->slug}")
                    ->setPriority(0.9)
                    ->setChangeFrequency('weekly')
                    ->setLastModificationDate($product->updated_at)
            );
        });

        // ── ADD THIS BLOCK ────────────────────────────────────────────────
        // Landing pages (/lp/{slug})
        Product::where('is_active', true)
            ->where('has_landing_page', true)
            ->each(function (Product $product) use ($sitemap) {
                $sitemap->add(
                    Url::create("/lp/{$product->slug}")
                        ->setPriority(0.7)
                        ->setChangeFrequency('weekly')
                        ->setLastModificationDate($product->updated_at)
                );
            });
        // ─────────────────────────────────────────────────────────────────

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('Sitemap generated successfully at public/sitemap.xml');
    }
}
