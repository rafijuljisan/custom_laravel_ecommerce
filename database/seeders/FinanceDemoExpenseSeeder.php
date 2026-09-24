<?php

namespace Database\Seeders;

use App\Models\Finance\Expense;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinancialAccount;
use App\Services\Finance\ExpenseService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoExpenseSeeder extends Seeder
{
    public function run(): void
    {
        if (Expense::exists()) {
            $this->command?->info('Expenses already exist, skipping.');
            return;
        }

        $account = FinancialAccount::first();

        if (! $account) {
            $this->command?->warn('No accounts found — skipping expense demo.');
            return;
        }

        $rows = [
            ['category' => 'office-rent',       'amount' => 20000, 'type' => 'indirect', 'desc' => 'Monthly office rent'],
            ['category' => 'technology-hosting', 'amount' => 3000,  'type' => 'indirect', 'desc' => 'Server hosting'],
            ['category' => 'operations-packaging', 'amount' => 1500, 'type' => 'direct',  'desc' => 'Packaging materials'],
        ];

        $service = app(ExpenseService::class);

        foreach ($rows as $i => $row) {
            $category = ExpenseCategory::where('slug', $row['category'])->first();

            if (! $category) {
                $this->command?->warn("Category [{$row['category']}] not found — run FinanceCategorySeeder first. Skipping.");
                continue;
            }

            try {
                $service->create([
                    'expense_date'         => now()->subDays(10 - $i)->toDateString(),
                    'amount'               => $row['amount'],
                    'expense_category_id'  => $category->id,
                    'expense_type'         => $row['type'],
                    'financial_account_id' => $account->id,
                    'description'          => $row['desc'],
                ]);
            } catch (DomainException $e) {
                $this->command?->warn("Expense skipped ({$row['desc']}): " . $e->getMessage());
            }
        }

        $this->command?->info('Demo expenses created.');
    }
}
