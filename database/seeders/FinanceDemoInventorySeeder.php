<?php

namespace Database\Seeders;

use App\Models\Finance\InventoryMovement;
use App\Models\Product;
use App\Services\Finance\InventoryService;
use DomainException;
use Illuminate\Database\Seeder;

class FinanceDemoInventorySeeder extends Seeder
{
    /** Gives up to 3 real products opening stock, so the rest of the demo has something to sell. */
    public function run(): void
    {
        $service = app(InventoryService::class);
        $date    = now()->subDays(45)->toDateString();

        $products = Product::orderBy('id')->limit(3)->get();

        if ($products->isEmpty()) {
            $this->command?->warn('No products found — skipping inventory demo. Add products first.');
            return;
        }

        foreach ($products as $i => $product) {
            if (InventoryMovement::where('product_id', $product->id)->exists()) {
                continue;
            }

            $cost = 80 + ($i * 30); // 80, 110, 140 — just varied placeholder costs
            $qty  = 50;

            try {
                $service->openingStock($product->id, $qty, $cost, $date);
                $this->command?->info("Opening stock: {$qty} x {$product->name} @ ৳{$cost}");
            } catch (DomainException $e) {
                $this->command?->warn("Skipped {$product->name}: " . $e->getMessage());
            }
        }
    }
}
