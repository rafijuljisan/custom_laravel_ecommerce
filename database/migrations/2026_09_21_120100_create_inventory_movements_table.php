<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->date('movement_date')->index();
            $table->string('type', 30)->index();

            $table->integer('quantity');                              // signed
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);         // signed value change
            $table->integer('balance_qty');
            $table->decimal('balance_value', 14, 2);
            $table->decimal('avg_cost_after', 14, 4);
            $table->decimal('cost_variance', 14, 2)->default(0);      // correction when real cost replaces a provisional one
            $table->boolean('cost_missing')->default(false);          // stock left with no known cost

            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('source_key', 191)->nullable()->unique();  // idempotency guard
            $table->string('notes', 500)->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
