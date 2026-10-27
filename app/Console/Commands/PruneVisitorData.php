<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Illuminate\Console\Command;

class PruneVisitorData extends Command
{
    protected $signature = 'visitors:prune {--days=180 : Keep per-page-view rows newer than this many days}';

    protected $description = 'Delete old page-view rows. Session rows are kept so lifetime totals stay correct.';

    public function handle(): int
    {
        $days   = max(30, (int) $this->option('days'));
        $cutoff = now()->subDays($days);
        $total  = 0;

        do {
            $deleted = PageView::where('created_at', '<', $cutoff)->limit(5000)->delete();
            $total  += $deleted;
        } while ($deleted > 0);

        $this->info("Pruned {$total} page-view rows older than {$days} days.");

        return self::SUCCESS;
    }
}
