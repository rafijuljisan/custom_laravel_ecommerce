<?php

namespace Database\Seeders;

use App\Models\Finance\BusinessOwner;
use App\Services\Finance\OwnershipService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoOwnerSeeder extends Seeder
{
    public function run(): void
    {
        if (BusinessOwner::exists()) {
            $this->command?->info('Business owners already exist, skipping.');
            return;
        }

        $ownerA = BusinessOwner::create(['name' => 'Jisan', 'is_active' => true]);
        $ownerB = BusinessOwner::create(['name' => 'Partner A', 'is_active' => true]);

        try {
            app(OwnershipService::class)->saveVersion(
                now()->subDays(60)->toDateString(),
                [
                    ['business_owner_id' => $ownerA->id, 'percentage' => 60],
                    ['business_owner_id' => $ownerB->id, 'percentage' => 40],
                ],
                null,
                'Demo ownership split.'
            );
        } catch (DomainException $e) {
            $this->command?->warn('Ownership split skipped: ' . $e->getMessage());
        }

        $this->command?->info('Demo owners and ownership split created (60/40).');
    }
}
