<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        // Parent Categories
        $electronics = Category::create([
            'name' => 'Electronics',
            'slug' => Str::slug('Electronics'),
            'is_active' => true,
            'parent_id' => null,
        ]);

        $clothing = Category::create([
            'name' => 'Clothing',
            'slug' => Str::slug('Clothing'),
            'is_active' => true,
            'parent_id' => null,
        ]);

        // Subcategories
        Category::create([
            'name' => 'Laptops',
            'slug' => Str::slug('Laptops'),
            'is_active' => true,
            'parent_id' => $electronics->id,
        ]);

        Category::create([
            'name' => 'Mens Shirts',
            'slug' => Str::slug('Mens Shirts'),
            'is_active' => true,
            'parent_id' => $clothing->id,
        ]);
    }
}
