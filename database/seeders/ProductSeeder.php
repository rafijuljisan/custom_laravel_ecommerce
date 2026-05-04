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
        // Fetch Categories
        $laptopCat = Category::where('slug', 'laptops')->first();
        $shirtCat = Category::where('slug', 'mens-shirts')->first();
        $phoneCat = Category::where('slug', 'smartphones')->first();
        $audioCat = Category::where('slug', 'audio-headphones')->first();
        $shoeCat = Category::where('slug', 'footwear')->first();
        $furnitureCat = Category::where('slug', 'furniture')->first();

        // Create Common Tags
        $tags = [
            'apple' => Tag::firstOrCreate(['slug' => 'apple'], ['name' => 'Apple']),
            'samsung' => Tag::firstOrCreate(['slug' => 'samsung'], ['name' => 'Samsung']),
            'sony' => Tag::firstOrCreate(['slug' => 'sony'], ['name' => 'Sony']),
            'nike' => Tag::firstOrCreate(['slug' => 'nike'], ['name' => 'Nike']),
            'sale' => Tag::firstOrCreate(['slug' => 'sale'], ['name' => 'On Sale']),
            'bestseller' => Tag::firstOrCreate(['slug' => 'bestseller'], ['name' => 'Bestseller']),
        ];

        // --- 1. LAPTOP ---
        $macbook = Product::create([
            'name' => 'MacBook Pro M3',
            'slug' => Str::slug('MacBook Pro M3'),
            'category_id' => $laptopCat->id ?? 1,
            'base_price' => 150000,
            'discount_price' => 145000,
            'short_description' => 'Latest Apple Silicon Mac.',
            'description' => 'Full detailed description of the MacBook Pro...',
            'is_active' => true,
            'is_featured' => true,
        ]);
        $macbook->tags()->sync([$tags['apple']->id, $tags['bestseller']->id]);
        $macbook->attributes()->createMany([
            ['attribute_key' => 'Processor', 'attribute_value' => 'M3 Pro', 'sort_order' => 0],
            ['attribute_key' => 'RAM', 'attribute_value' => '16GB', 'sort_order' => 1]
        ]);
        $macbook->variants()->createMany([
            ['sku' => 'MAC-M3-512', 'attribute_name' => 'Storage', 'attribute_value' => '512GB', 'price_adjustment' => 0, 'stock_quantity' => 10],
            ['sku' => 'MAC-M3-1TB', 'attribute_name' => 'Storage', 'attribute_value' => '1TB', 'price_adjustment' => 20000, 'stock_quantity' => 5],
        ]);

        // --- 2. SMARTPHONE ---
        $galaxy = Product::create([
            'name' => 'Samsung Galaxy S24 Ultra',
            'slug' => Str::slug('Samsung Galaxy S24 Ultra'),
            'category_id' => $phoneCat->id ?? 1,
            'base_price' => 130000,
            'discount_price' => null,
            'short_description' => 'AI powered flagship smartphone.',
            'description' => 'Experience the power of Galaxy AI with the new S24 Ultra.',
            'is_active' => true,
            'is_featured' => true,
        ]);
        $galaxy->tags()->sync([$tags['samsung']->id]);
        $galaxy->attributes()->createMany([
            ['attribute_key' => 'Camera', 'attribute_value' => '200MP', 'sort_order' => 0],
            ['attribute_key' => 'Battery', 'attribute_value' => '5000mAh', 'sort_order' => 1]
        ]);
        $galaxy->variants()->createMany([
            ['sku' => 'S24U-BLK-256', 'attribute_name' => 'Color', 'attribute_value' => 'Titanium Black', 'price_adjustment' => 0, 'stock_quantity' => 20],
            ['sku' => 'S24U-GRY-256', 'attribute_name' => 'Color', 'attribute_value' => 'Titanium Gray', 'price_adjustment' => 0, 'stock_quantity' => 15],
        ]);

        // --- 3. AUDIO ---
        $headphones = Product::create([
            'name' => 'Sony WH-1000XM5',
            'slug' => Str::slug('Sony WH-1000XM5'),
            'category_id' => $audioCat->id ?? 1,
            'base_price' => 35000,
            'discount_price' => 32000,
            'short_description' => 'Industry-leading noise canceling headphones.',
            'description' => 'The best active noise cancellation available in wireless over-ear headphones.',
            'is_active' => true,
            'is_featured' => false,
        ]);
        $headphones->tags()->sync([$tags['sony']->id, $tags['sale']->id]);
        $headphones->attributes()->create(['attribute_key' => 'Type', 'attribute_value' => 'Over-Ear', 'sort_order' => 0]);
        $headphones->variants()->createMany([
            ['sku' => 'SONY-XM5-BLK', 'attribute_name' => 'Color', 'attribute_value' => 'Black', 'price_adjustment' => 0, 'stock_quantity' => 30],
            ['sku' => 'SONY-XM5-SLV', 'attribute_name' => 'Color', 'attribute_value' => 'Silver', 'price_adjustment' => 0, 'stock_quantity' => 25],
        ]);

        // --- 4. CLOTHING ---
        $shirt = Product::create([
            'name' => 'Premium Cotton T-Shirt',
            'slug' => Str::slug('Premium Cotton T-Shirt'),
            'category_id' => $shirtCat->id ?? 2,
            'base_price' => 500,
            'discount_price' => null,
            'short_description' => 'Comfortable everyday wear.',
            'description' => '100% cotton premium t-shirt.',
            'is_active' => true,
            'is_featured' => false,
        ]);
        $shirt->variants()->createMany([
            ['sku' => 'TSHIRT-M', 'attribute_name' => 'Size', 'attribute_value' => 'Medium', 'price_adjustment' => 0, 'stock_quantity' => 50],
            ['sku' => 'TSHIRT-L', 'attribute_name' => 'Size', 'attribute_value' => 'Large', 'price_adjustment' => 0, 'stock_quantity' => 50],
            ['sku' => 'TSHIRT-XL', 'attribute_name' => 'Size', 'attribute_value' => 'X-Large', 'price_adjustment' => 50, 'stock_quantity' => 30],
        ]);

        // --- 5. FOOTWEAR ---
        $shoes = Product::create([
            'name' => 'Nike Air Zoom Pegasus',
            'slug' => Str::slug('Nike Air Zoom Pegasus'),
            'category_id' => $shoeCat->id ?? 2,
            'base_price' => 12000,
            'discount_price' => null,
            'short_description' => 'Reliable daily running shoe.',
            'description' => 'Your workhorse with wings returns.',
            'is_active' => true,
            'is_featured' => true,
        ]);
        $shoes->tags()->sync([$tags['nike']->id]);
        $shoes->variants()->createMany([
            ['sku' => 'PEG-BLK-9', 'attribute_name' => 'Size', 'attribute_value' => 'US 9', 'price_adjustment' => 0, 'stock_quantity' => 12],
            ['sku' => 'PEG-BLK-10', 'attribute_name' => 'Size', 'attribute_value' => 'US 10', 'price_adjustment' => 0, 'stock_quantity' => 18],
        ]);

        // --- 6. FURNITURE ---
        $chair = Product::create([
            'name' => 'Ergonomic Office Chair',
            'slug' => Str::slug('Ergonomic Office Chair'),
            'category_id' => $furnitureCat->id ?? 3,
            'base_price' => 15000,
            'discount_price' => 13500,
            'short_description' => 'Supportive mesh chair for long hours.',
            'description' => 'Adjustable lumbar support and breathable mesh back.',
            'is_active' => true,
            'is_featured' => false,
        ]);
        $chair->attributes()->create(['attribute_key' => 'Material', 'attribute_value' => 'Mesh/Plastic', 'sort_order' => 0]);
        $chair->variants()->create([
            'sku' => 'CHAIR-ERG-BLK',
            'attribute_name' => 'Color',
            'attribute_value' => 'Black',
            'price_adjustment' => 0,
            'stock_quantity' => 8,
        ]);
    }
}
