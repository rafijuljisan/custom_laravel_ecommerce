<?php

namespace App\Observers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SitemapObserver
{
    /**
     * Minimum seconds between queued sitemap rebuilds. Prevents every single
     * product/category save (e.g. rapid admin edits) from each queuing its
     * own full sitemap regeneration.
     */
    private const DEBOUNCE_SECONDS = 300; // 5 minutes

    public function saved($model): void
    {
        $this->queueDebounced();
    }

    public function deleted($model): void
    {
        $this->queueDebounced();
    }

    private function queueDebounced(): void
    {
        // Cache::add() only succeeds if the key doesn't already exist —
        // atomic, so concurrent saves can't both slip through and both queue.
        $acquired = Cache::add('sitemap:pending-rebuild', true, self::DEBOUNCE_SECONDS);

        if ($acquired) {
            Artisan::queue('sitemap:generate');
        }
    }
}
