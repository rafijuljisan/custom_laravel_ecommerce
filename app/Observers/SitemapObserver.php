<?php

namespace App\Observers;

use Illuminate\Support\Facades\Artisan;

class SitemapObserver
{
    public function saved($model): void
    {
        Artisan::queue('sitemap:generate');
    }

    public function deleted($model): void
    {
        Artisan::queue('sitemap:generate');
    }
}
