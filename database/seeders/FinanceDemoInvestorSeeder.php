<?php

namespace Database\Seeders;

use App\Models\Finance\Investor;
use Illuminate\Database\Seeder;

class FinanceDemoInvestorSeeder extends Seeder
{
    public function run(): void
    {
        Investor::firstOrCreate(
            ['name' => 'Investor X'],
            ['phone' => '01711000010', 'is_active' => true, 'notes' => 'Demo product investor.']
        );

        $this->command?->info('Demo investor ready.');
    }
}
