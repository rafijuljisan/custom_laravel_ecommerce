<?php

namespace Database\Seeders;

use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\MarketingCampaign;
use App\Models\Finance\MarketingPlatform;
use App\Models\Product;
use App\Services\Finance\MarketingService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoCampaignSeeder extends Seeder
{
    public function run(): void
    {
        if (MarketingCampaign::exists()) {
            $this->command?->info('Marketing campaigns already exist, skipping.');
            return;
        }

        $platform = MarketingPlatform::where('slug', 'meta')->first();
        $category = ExpenseCategory::where('slug', 'marketing-meta-ads')->first();
        $account  = FinancialAccount::first();
        $product  = Product::orderBy('id')->first();

        if (! $platform || ! $category || ! $account || ! $product) {
            $this->command?->warn('Missing platform/category/account/product — skipping campaign demo. Run FinancePlatformSeeder and FinanceCategorySeeder first.');
            return;
        }

        $campaign = MarketingCampaign::create([
            'marketing_platform_id' => $platform->id,
            'name'                  => 'Demo Campaign - Sept',
            'expense_category_id'   => $category->id,
            'is_active'             => true,
        ]);

        $service = app(MarketingService::class);

        try {
            $service->saveAllocation($campaign, now()->subDays(15)->toDateString(), [
                ['product_id' => $product->id, 'percentage' => 100],
            ]);

            $service->logSpend([
                'marketing_campaign_id' => $campaign->id,
                'spend_date'            => now()->subDays(5)->toDateString(),
                'amount'                => 1000,
                'financial_account_id'  => $account->id,
                'notes'                 => 'Demo ad spend',
            ]);

            $this->command?->info('Demo campaign, allocation and spend created.');
        } catch (DomainException $e) {
            $this->command?->warn('Campaign demo skipped: ' . $e->getMessage());
        }
    }
}
