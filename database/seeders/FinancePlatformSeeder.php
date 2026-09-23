<?php

namespace Database\Seeders;

use App\Models\Finance\MarketingPlatform;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FinancePlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Meta', 'TikTok', 'Google', 'Other'] as $i => $name) {
            MarketingPlatform::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'sort_order' => $i * 10]
            );
        }
    }
}
