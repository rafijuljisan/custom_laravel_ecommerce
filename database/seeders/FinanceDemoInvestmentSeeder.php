<?php

namespace Database\Seeders;

use App\Models\Finance\FinancialAccount;
use App\Models\Finance\Investor;
use App\Models\Finance\ProductInvestmentTransaction;
use App\Models\Product;
use App\Services\Finance\InvestmentProfitRuleService;
use App\Services\Finance\InvestmentService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoInvestmentSeeder extends Seeder
{
    public function run(): void
    {
        if (ProductInvestmentTransaction::exists()) {
            $this->command?->info('Product investments already exist, skipping.');
            return;
        }

        $investor = Investor::first();
        $account  = FinancialAccount::where('type', 'bank')->first() ?? FinancialAccount::first();
        $product  = Product::orderBy('id')->skip(1)->first() ?? Product::first();

        if (! $investor || ! $account || ! $product) {
            $this->command?->warn('Missing investor/account/product — skipping investment demo.');
            return;
        }

        $investment = app(InvestmentService::class);

        try {
            $investment->recordTransaction([
                'product_id'           => $product->id,
                'investor_id'          => $investor->id,
                'type'                 => 'investment',
                'amount'               => 50000,
                'transaction_date'     => now()->subDays(40)->toDateString(),
                'financial_account_id' => $account->id,
                'notes'                => 'Demo investor capital.',
            ]);

            $investment->recordTransaction([
                'product_id'           => $product->id,
                'investor_id'          => null, // company's own capital in the same product
                'type'                 => 'investment',
                'amount'               => 20000,
                'transaction_date'     => now()->subDays(40)->toDateString(),
                'financial_account_id' => $account->id,
                'notes'                => 'Company capital in this product.',
            ]);

            $investment->recomputeFromTransactions($product->id, now()->subDays(40)->toDateString());

            app(InvestmentProfitRuleService::class)->saveVersion($product->id, [
                'effective_from'      => now()->subDays(40)->toDateString(),
                'basis'               => 'contribution_margin',
                'loss_sharing'        => false,
                'model'               => 'investor_first',
                'fixed_deduction_pct' => 0,
                'capital_return_mode' => 'on_exit',
                'notes'               => 'Demo profit-sharing rule.',
            ]);

            $this->command?->info("Demo investment created for \"{$product->name}\" (Investor X 71.4% / Company 28.6%, approx).");
        } catch (DomainException $e) {
            $this->command?->warn('Investment demo skipped: ' . $e->getMessage());
        }
    }
}
