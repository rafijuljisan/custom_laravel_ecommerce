<?php

namespace Database\Seeders;

use App\Models\Finance\ProfitRuleVersion;
use Illuminate\Database\Seeder;

class FinanceProfitRuleSeeder extends Seeder
{
    /** A sensible default: 30% reinvestment / 10% reserve / 60% distributable. Editable any time in Profit Rules. */
    public function run(): void
    {
        if (ProfitRuleVersion::exists()) {
            return;
        }

        ProfitRuleVersion::create([
            'effective_from'    => now()->toDateString(),
            'reinvestment_pct'  => 30,
            'reserve_pct'       => 10,
            'distributable_pct' => 60,
            'notes'             => 'Default starting rule — adjust to match your actual business decisions.',
        ]);
    }
}
