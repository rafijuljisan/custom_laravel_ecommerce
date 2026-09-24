<?php

namespace Database\Seeders;

use App\Models\Finance\FinancialAccount;
use App\Models\Finance\Purchase;
use App\Models\Finance\Vendor;
use App\Models\Product;
use App\Services\Finance\PurchaseService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoPurchaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Purchase::exists()) {
            $this->command?->info('Purchases already exist, skipping.');
            return;
        }

        $vendor  = Vendor::first();
        $account = FinancialAccount::where('type', 'bank')->first() ?? FinancialAccount::first();
        $product = Product::orderBy('id')->first();

        if (! $vendor || ! $account || ! $product) {
            $this->command?->warn('Missing vendor, account or product — skipping purchase demo. Run FinanceDemoVendorSeeder/FinanceDemoAccountSeeder first.');
            return;
        }

        try {
            $purchase = app(PurchaseService::class)->create(
                [
                    'vendor_id'      => $vendor->id,
                    'purchase_date'  => now()->subDays(20)->toDateString(),
                    'reference_no'   => 'DEMO-INV-001',
                    'extra_cost'     => 200, // e.g. freight
                    'notes'          => 'Demo purchase seeded for testing.',
                ],
                [
                    ['product_id' => $product->id, 'quantity' => 30, 'unit_cost' => 100],
                ],
                [
                    'amount'               => 2000, // partial payment
                    'financial_account_id' => $account->id,
                ]
            );

            $this->command?->info("Demo purchase {$purchase->number} created (partially paid).");
        } catch (DomainException $e) {
            $this->command?->warn('Purchase demo skipped: ' . $e->getMessage());
        }
    }
}
