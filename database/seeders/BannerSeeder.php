<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Banner;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        Banner::create([
            'title' => 'Summer Sale 2024',
            'link_url' => '/shop?category=clothing',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Banner::create([
            'title' => 'New Electronics Arrival',
            'link_url' => '/shop?category=electronics',
            'sort_order' => 2,
            'is_active' => true,
        ]);
    }
}
