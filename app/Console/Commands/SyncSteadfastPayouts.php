<?php

namespace App\Console\Commands;

use App\Services\Finance\CourierPayoutImporter;
use App\Services\SteadfastService;
use Illuminate\Console\Command;

class SyncSteadfastPayouts extends Command
{
    protected $signature   = 'steadfast:sync-payouts {--pages=3 : How many pages of payouts to scan}';
    protected $description = 'Mark orders as paid by Steadfast based on its paid payouts.';

    public function handle(CourierPayoutImporter $importer, SteadfastService $steadfast): int
    {
        if (! $steadfast->isConfigured()) {
            $this->warn('Steadfast is not configured; nothing to do.');

            return self::SUCCESS;
        }

        try {
            $count = $importer->syncSteadfastPaid(max(1, (int) $this->option('pages')));
        } catch (\Throwable $e) {
            $this->error('Payout sync failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Marked {$count} parcel(s) as paid.");

        return self::SUCCESS;
    }
}
