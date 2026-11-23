<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class BackfillOrderConfirmations extends Command
{
    protected $signature = 'orders:backfill-confirmations {--dry-run : Show how many orders would be updated without saving}';

    protected $description = 'Fill confirmed_by / confirmed_at on old orders from the Spatie activity log (first Pending/On Hold/Scheduled → Processing by a user).';

    public function handle(): int
    {
        $dryRun    = (bool) $this->option('dry-run');
        $orderType = (new Order)->getMorphClass();
        $userType  = (new User)->getMorphClass();
        $userIds   = User::pluck('id')->flip();

        $updated = 0;
        $skipped = 0;

        // chunkById walks oldest → newest, and each order is only filled while
        // confirmed_at is still null, so the FIRST confirmation always wins.
        Activity::query()
            ->where('log_name', 'order')
            ->where('subject_type', $orderType)
            ->where('causer_type', $userType)
            ->whereNotNull('causer_id')
            ->where('properties->attributes->status', 'processing')
            ->whereIn('properties->old->status', Order::CONFIRMABLE_FROM)
            ->chunkById(500, function ($activities) use ($dryRun, $userIds, &$updated, &$skipped) {
                foreach ($activities as $activity) {
                    if (! $userIds->has((int) $activity->causer_id)) {
                        $skipped++;
                        continue;
                    }

                    // Query builder on purpose: no model events, so no notes and no new log rows.
                    $query = DB::table('orders')
                        ->where('id', $activity->subject_id)
                        ->whereNull('confirmed_at');

                    if ($dryRun) {
                        $updated += $query->exists() ? 1 : 0;
                        continue;
                    }

                    $updated += $query->update([
                        'confirmed_by'   => (int) $activity->causer_id,
                        'confirmed_at'   => $activity->created_at->format('Y-m-d H:i:s'),
                        'confirmed_from' => data_get($activity->properties, 'old.status'),
                    ]);
                }
            });

        $this->info(($dryRun ? '[dry run] Would update ' : 'Updated ') . "{$updated} order(s). Skipped {$skipped} (user no longer exists).");

        return self::SUCCESS;
    }
}
