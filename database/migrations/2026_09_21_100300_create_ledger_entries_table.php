<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->date('entry_date')->index();
            $table->foreignId('financial_period_id')->constrained('financial_periods')->restrictOnDelete();

            $table->string('entry_type', 40)->index();
            $table->string('pl_class', 20)->default('none');
            $table->string('direction', 3);                     // in | out
            $table->decimal('amount', 14, 2);                   // always positive

            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->restrictOnDelete();
            $table->string('expense_type', 20)->nullable();     // direct | indirect
            $table->unsignedBigInteger('product_id')->nullable()->index();

            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('source_key', 191)->nullable()->unique(); // idempotency guard

            $table->unsignedBigInteger('reverses_entry_id')->nullable()->unique(); // one reversal per entry
            $table->string('description', 500)->nullable();
            $table->json('meta')->nullable();

            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->timestamp('created_at')->nullable();

            $table->foreign('reverses_entry_id')->references('id')->on('ledger_entries')->restrictOnDelete();

            $table->index(['financial_account_id', 'entry_date']);
            $table->index(['financial_period_id', 'pl_class']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ledger_entries');
    }
};
