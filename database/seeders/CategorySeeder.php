<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categoryTree = [
            'Electronics' => [
                'Laptops',
                'Smartphones',
                'Audio & Headphones',
                'Wearables'
            ],
            'Clothing' => [
                'Mens Shirts',
                'Womens Dresses',
                'Footwear',
                'Accessories'
            ],
            'Home & Kitchen' => [
                'Furniture',
                'Appliances',
                'Decor'
            ],
            'Sports & Outdoors' => [
                'Fitness Equipment',
                'Camping Gear'
            ]
        ];

        foreach ($categoryTree as $parentName => $subcategories) {
            // Create Parent Category
            $parent = Category::create([
                'name' => $parentName,
                'slug' => Str::slug($parentName),
                'is_active' => true,
                'parent_id' => null,
            ]);

            // Create Subcategories
            foreach ($subcategories as $subName) {
                Category::create([
                    'name' => $subName,
                    'slug' => Str::slug($subName),
                    'is_active' => true,
                    'parent_id' => $parent->id,
                ]);
            }
        }
    }
}
