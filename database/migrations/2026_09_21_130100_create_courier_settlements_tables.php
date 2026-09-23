<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_settlements', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('courier', 30)->index();
            $table->date('settlement_date')->index();
            $table->string('statement_ref', 100)->nullable();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->decimal('total_collected', 14, 2)->default(0);
            $table->decimal('other_charge', 14, 2)->default(0);
            $table->decimal('total_charges', 14, 2)->default(0);
            $table->decimal('net_payout', 14, 2)->default(0);
            $table->unsignedInteger('parcel_count')->default(0);
            $table->string('status', 20)->default('posted')->index();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('courier_settlement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_settlement_id')->constrained('courier_settlements')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('order_number', 100);
            $table->string('outcome', 20);
            $table->decimal('collected_amount', 14, 2)->default(0);
            $table->decimal('delivery_charge', 14, 2)->default(0);
            $table->decimal('cod_fee', 14, 2)->default(0);
            $table->decimal('return_charge', 14, 2)->default(0);
            $table->json('delivered_items')->nullable(); // [{finance_item_id, qty}] used to undo the settlement
            $table->string('status', 20)->default('posted')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_settlement_lines');
        Schema::dropIfExists('courier_settlements');
    }
};
