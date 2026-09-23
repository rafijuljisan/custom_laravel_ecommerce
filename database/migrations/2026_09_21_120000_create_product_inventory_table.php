<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_inventory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->unique(); // no FK: deleting a product must never break finance history
            $table->integer('qty_on_hand')->default(0);          // signed: may go negative (sold before purchase recorded)
            $table->decimal('avg_cost', 14, 4)->default(0);
            $table->decimal('inventory_value', 14, 2)->default(0);
            $table->decimal('fallback_cost', 14, 2)->default(0); // manual estimate used until real purchase costs exist
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_inventory');
    }
};
