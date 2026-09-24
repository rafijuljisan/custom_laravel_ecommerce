<?php

namespace Database\Seeders;

use App\Models\Finance\FinancialAccount;
use App\Services\Finance\AccountService;
use Illuminate\Database\Seeder;

class FinanceDefaultAccountSeeder extends Seeder
{
    /** Every business needs at least one account to post anything to. */
    public function run(): void
    {
        if (FinancialAccount::exists()) {
            return;
        }

        app(AccountService::class)->create([
            'name'            => 'Cash',
            'type'            => 'cash',
            'opening_balance' => 0,
        ]);

        $this->command?->info('Created default Cash account.');
    }
}
