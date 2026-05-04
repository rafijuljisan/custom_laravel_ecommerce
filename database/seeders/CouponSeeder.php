<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Coupon;
use Carbon\Carbon;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::create([
            'code' => 'WELCOME50',
            'type' => 'fixed',
            'value' => 50,
            'min_spend' => 500,
            'expires_at' => Carbon::now()->addMonths(1),
            'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'WINTER10',
            'type' => 'percent',
            'value' => 10,
            'min_spend' => 1000,
            'expires_at' => null, // Never expires
            'is_active' => true,
        ]);
    }
}
