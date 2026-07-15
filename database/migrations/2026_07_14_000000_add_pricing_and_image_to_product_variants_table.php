<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedBigInteger('image_id')->nullable()->after('stock_quantity');
            $table->decimal('price_override', 10, 2)->nullable()->after('price_adjustment');

            $table->foreign('image_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropForeign(['image_id']);
            $table->dropColumn(['image_id', 'price_override']);
        });
    }
};
