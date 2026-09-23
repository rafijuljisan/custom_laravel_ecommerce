<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_finance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique(); // no FK: finance history must survive order changes
            $table->string('status', 20)->default('dispatched')->index(); // dispatched | return_pending | completed | error
            $table->boolean('is_legacy')->default(false);
            $table->boolean('cost_missing')->default(false);
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('attention_note', 500)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('order_finance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_finance_id')->constrained('order_finance')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->index();
            $table->unsignedBigInteger('order_item_id')->unique();
            $table->unsignedBigInteger('product_id')->nullable()->index(); // the product that was SOLD (may be a bundle)
            $table->string('product_name');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('qty_delivered')->default(0);
            $table->unsignedInteger('qty_restocked')->default(0);
            $table->unsignedInteger('qty_damaged')->default(0);
            $table->decimal('unit_price', 14, 2)->default(0);
            $table->decimal('unit_cost', 14, 4)->default(0);       // cost of ONE sold unit (all components)
            $table->timestamps();
        });

        Schema::create('order_finance_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_finance_item_id')->constrained('order_finance_items')->cascadeOnDelete();
            $table->unsignedBigInteger('stock_product_id')->index(); // the stocked product actually taken out of inventory
            $table->unsignedInteger('qty_per_unit')->default(1);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_finance_components');
        Schema::dropIfExists('order_finance_items');
        Schema::dropIfExists('order_finance');
    }
};
