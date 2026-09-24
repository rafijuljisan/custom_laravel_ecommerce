<?php

namespace Database\Seeders;

use App\Models\Finance\Vendor;
use Illuminate\Database\Seeder;

class FinanceDemoVendorSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = [
            ['name' => 'Dhaka Packaging Supplies', 'contact_person' => 'Karim Vai', 'phone' => '01711000001'],
            ['name' => 'Zero Body Mist Factory',   'contact_person' => 'Rahim Sheikh', 'phone' => '01711000002'],
        ];

        foreach ($vendors as $data) {
            Vendor::firstOrCreate(['name' => $data['name']], $data + ['is_active' => true]);
        }

        $this->command?->info('Demo vendors ready.');
    }
}
