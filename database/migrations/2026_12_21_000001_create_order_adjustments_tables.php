<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('type', 30);                        // partial_delivery | damage | discount
            $table->string('status', 20)->default('pending');  // pending | approved | rejected | reversed
            $table->decimal('amount', 12, 2);                  // money taken off the order
            $table->string('note', 500);

            // Snapshot taken when the adjustment is approved.
            $table->decimal('old_total', 12, 2)->nullable();
            $table->decimal('new_total', 12, 2)->nullable();

            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 255)->nullable();

            // Only used when the money was already collected from the customer.
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->string('refund_status', 10)->default('none'); // none | due | paid
            $table->string('refund_method', 30)->nullable();
            $table->string('refund_reference', 100)->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();

            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 255)->nullable();

            $table->timestamps();

            $table->index(['order_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('refund_status');
        });

        Schema::create('order_adjustment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_adjustment_id')->constrained('order_adjustments')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->decimal('amount', 12, 2);
            $table->string('stock_action', 10)->default('none'); // none | restock | damaged
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_adjustment_items');
        Schema::dropIfExists('order_adjustments');
    }
};
