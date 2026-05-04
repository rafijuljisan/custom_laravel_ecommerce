<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'store_name', 'value' => 'Lara E-commerce'],
            ['key' => 'store_email', 'value' => 'support@laraecommerce.test'],
            ['key' => 'store_phone', 'value' => '+880123456789'],
            ['key' => 'store_address', 'value' => '123 Dhaka, Bangladesh'],
            ['key' => 'store_currency', 'value' => '৳'],
            ['key' => 'shipping_cost', 'value' => '60'],
            ['key' => 'free_shipping_above', 'value' => '999'],
            ['key' => 'order_prefix', 'value' => 'ORD'],
            ['key' => 'facebook', 'value' => 'https://facebook.com'],
            ['key' => 'instagram', 'value' => 'https://instagram.com'],
            ['key' => 'whatsapp', 'value' => '1234567890'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value']]
            );
        }
    }
}
