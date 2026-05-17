<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrateProductImagesToSpatie extends Command
{
    protected $signature   = 'images:migrate-to-spatie';
    protected $description = 'Migrate ProductImage records to Spatie Media Library';

    public function handle(): void
    {
        $products = Product::with('images')->get();

        foreach ($products as $product) {
            if ($product->images->isEmpty()) continue;

            $this->line("Migrating: {$product->name}");

            foreach ($product->images->sortBy('sort_order') as $img) {
                $fullPath = Storage::disk('public')->path($img->path);

                if (!file_exists($fullPath)) {
                    $this->warn("  File not found: {$img->path}");
                    continue;
                }

                $media = $product
                    ->addMedia($fullPath)
                    ->preservingOriginal()     // keep old file for safety
                    ->usingName($product->name)
                    ->toMediaCollection('images');

                $this->line("  ✓ {$img->path} → media ID {$media->id}");
            }

            $this->info("  Done: {$product->name}");
        }

        $this->info('✅ All images migrated to Spatie Media Library.');
    }
}
