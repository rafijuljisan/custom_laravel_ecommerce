<?php

namespace Database\Seeders;

use App\Models\Finance\FinancialAccount;
use App\Services\Finance\AccountService;
use Illuminate\Database\Seeder;

class FinanceDemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AccountService::class);
        $start   = now()->subDays(60)->toDateString();

        $accounts = [
            ['name' => 'Dutch Bangla Bank', 'type' => 'bank', 'opening_balance' => 150000],
            ['name' => 'bKash Merchant',    'type' => 'mobile_wallet', 'opening_balance' => 25000],
            ['name' => 'Meta Ads Wallet',   'type' => 'ad_wallet', 'opening_balance' => 0],
        ];

        foreach ($accounts as $data) {
            if (FinancialAccount::where('name', $data['name'])->exists()) {
                continue;
            }

            $service->create($data + ['opening_balance_date' => $start]);
            $this->command?->info("Created account: {$data['name']}");
        }
    }
}
