<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ShipPendingSteadfastOrders extends Command
{
    protected $signature = 'steadfast:ship-pending {--dry-run : List the affected orders without changing them}';

    protected $description = 'Move Steadfast orders whose courier status is already "pending" to Shipped (no customer email).';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $found  = 0;
        $moved  = 0;
        $failed = 0;

        Order::query()
            ->where('courier', 'steadfast')
            ->whereNotNull('consignment_id')
            ->whereIn('status', ['pending', 'processing'])
            ->whereRaw('LOWER(TRIM(courier_status)) = ?', ['pending'])
            ->chunkById(100, function ($orders) use ($dryRun, &$found, &$moved, &$failed) {
                foreach ($orders as $order) {
                    $found++;

                    if ($dryRun) {
                        $this->line("#{$order->order_number} ({$order->status} → shipped)");
                        continue;
                    }

                    try {
                        if ($order->applyCourierTransition('shipped', 'Backfill: Steadfast status already pending')) {
                            $moved++;
                        }
                    } catch (\Throwable $e) {
                        $failed++;
                        Log::error('steadfast:ship-pending failed', ['order' => $order->id, 'error' => $e->getMessage()]);
                        $this->error("#{$order->order_number}: {$e->getMessage()}");
                    }
                }
            });

        $this->info($dryRun
            ? "{$found} order(s) would move to Shipped."
            : "{$moved} order(s) moved to Shipped, {$failed} failed.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
