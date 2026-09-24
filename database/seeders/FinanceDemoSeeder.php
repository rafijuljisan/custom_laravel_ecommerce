<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Orchestrates every finance demo seeder in dependency order.
 *
 * DO NOT run this on production — it creates fake vendors, owners, a purchase,
 * expenses, a marketing campaign and investor transactions, each posting real
 * ledger entries. Intended for local/staging environments only.
 *
 * Run with: php artisan db:seed --class=FinanceDemoSeeder
 */
class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            FinanceDemoAccountSeeder::class,
            FinanceDemoVendorSeeder::class,
            FinanceDemoOwnerSeeder::class,
            FinanceDemoInvestorSeeder::class,
            FinanceDemoInventorySeeder::class,
            FinanceDemoPurchaseSeeder::class,
            FinanceDemoExpenseSeeder::class,
            FinanceDemoCampaignSeeder::class,
            FinanceDemoInvestmentSeeder::class,
        ]);

        $this->command?->info('Finance demo data seeded.');
    }
}
