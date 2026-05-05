<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('shipping_zone_id')
                  ->nullable()
                  ->after('postal_code')
                  ->constrained('shipping_zones')
                  ->nullOnDelete();

            $table->decimal('weight_kg', 8, 2)
                  ->default(0)
                  ->after('shipping_zone_id');

            $table->string('tracking_number')
                  ->nullable()
                  ->after('weight_kg');

            $table->string('tracking_url')
                  ->nullable()
                  ->after('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['shipping_zone_id']);
            $table->dropColumn(['shipping_zone_id', 'weight_kg', 'tracking_number', 'tracking_url']);
        });
    }
};
