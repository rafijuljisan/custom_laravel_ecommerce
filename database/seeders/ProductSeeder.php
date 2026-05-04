<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $laptopCategory = Category::where('slug', 'laptops')->first();
        $shirtCategory = Category::where('slug', 'mens-shirts')->first();

        // 1. Create a Product
        $macbook = Product::create([
            'name' => 'MacBook Pro M3',
            'slug' => Str::slug('MacBook Pro M3'),
            'category_id' => $laptopCategory->id ?? 1,
            'base_price' => 150000,
            'discount_price' => 145000,
            'short_description' => 'Latest Apple Silicon Mac.',
            'description' => 'Full detailed description of the MacBook Pro...',
            'is_active' => true,
            'is_featured' => true,
        ]);

        // Add Tags
        $tag = Tag::firstOrCreate(['slug' => 'apple'], ['name' => 'Apple']);
        $macbook->tags()->sync([$tag->id]);

        // Add Attributes
        $macbook->attributes()->create(['attribute_key' => 'Processor', 'attribute_value' => 'M3 Pro', 'sort_order' => 0]);
        $macbook->attributes()->create(['attribute_key' => 'RAM', 'attribute_value' => '16GB', 'sort_order' => 1]);

        // Add Variants
        $macbook->variants()->create([
            'sku' => 'MAC-M3-512',
            'attribute_name' => 'Storage',
            'attribute_value' => '512GB',
            'price_adjustment' => 0,
            'stock_quantity' => 10,
        ]);

        $macbook->variants()->create([
            'sku' => 'MAC-M3-1TB',
            'attribute_name' => 'Storage',
            'attribute_value' => '1TB',
            'price_adjustment' => 20000,
            'stock_quantity' => 5,
        ]);

        // 2. Create another Product
        $shirt = Product::create([
            'name' => 'Premium Cotton T-Shirt',
            'slug' => Str::slug('Premium Cotton T-Shirt'),
            'category_id' => $shirtCategory->id ?? 2,
            'base_price' => 500,
            'discount_price' => null,
            'short_description' => 'Comfortable everyday wear.',
            'description' => '100% cotton premium t-shirt.',
            'is_active' => true,
            'is_featured' => false,
        ]);

        $shirt->variants()->create([
            'sku' => 'TSHIRT-L',
            'attribute_name' => 'Size',
            'attribute_value' => 'Large',
            'price_adjustment' => 0,
            'stock_quantity' => 50,
        ]);
    }
}
