<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->string('batch_token', 64)->index();
            $table->string('type', 30)->index();
            $table->date('incident_date')->index();

            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');            // units of this stock product
            $table->unsignedInteger('item_qty')->nullable(); // units of the sold order item (order incidents)
            $table->decimal('unit_cost', 12, 4)->default(0);
            $table->decimal('total_cost', 14, 2)->default(0);
            $table->boolean('cost_missing')->default(false);

            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('order_number')->nullable();
            $table->unsignedBigInteger('order_finance_item_id')->nullable()->index();
            $table->string('courier', 30)->nullable();

            $table->string('recipient_name', 150)->nullable();
            $table->string('reason', 255)->nullable();
            $table->text('note')->nullable();

            $table->string('status', 20)->default('posted')->index();
            $table->string('claim_status', 20)->default('none')->index();
            $table->decimal('claim_amount', 14, 2)->nullable();
            $table->decimal('claim_received', 14, 2)->default(0);

            $table->unsignedBigInteger('inventory_movement_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 400)->nullable();
            $table->timestamps();
        });

        Schema::table('order_finance_items', function (Blueprint $table) {
            $table->unsignedInteger('qty_lost')->default(0)->after('qty_damaged');
        });
    }

    public function down(): void
    {
        Schema::table('order_finance_items', function (Blueprint $table) {
            $table->dropColumn('qty_lost');
        });

        Schema::dropIfExists('stock_incidents');
    }
};
