<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name');                              // e.g. Dhaka City, Outside Dhaka, Nationwide
            $table->string('slug')->unique();                    // dhaka_city, outside_dhaka, nationwide
            $table->decimal('base_charge', 10, 2)->default(0);  // flat fee
            $table->decimal('per_kg_charge', 10, 2)->default(0);// extra per kg
            $table->decimal('free_above', 10, 2)->nullable();   // free shipping threshold (null = never free)
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Seed the three default zones
        DB::table('shipping_zones')->insert([
            [
                'name'          => 'Dhaka City',
                'slug'          => 'dhaka_city',
                'base_charge'   => 60.00,
                'per_kg_charge' => 10.00,
                'free_above'    => 1000.00,
                'is_active'     => true,
                'sort_order'    => 1,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'name'          => 'Outside Dhaka',
                'slug'          => 'outside_dhaka',
                'base_charge'   => 100.00,
                'per_kg_charge' => 15.00,
                'free_above'    => null,
                'is_active'     => true,
                'sort_order'    => 2,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
            [
                'name'          => 'Nationwide',
                'slug'          => 'nationwide',
                'base_charge'   => 150.00,
                'per_kg_charge' => 20.00,
                'free_above'    => null,
                'is_active'     => true,
                'sort_order'    => 3,
                'created_at'    => now(),
                'updated_at'    => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_zones');
    }
};
