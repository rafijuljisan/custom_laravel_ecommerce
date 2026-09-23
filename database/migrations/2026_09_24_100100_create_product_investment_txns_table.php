<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only capital ledger for a product. investor_id = null means the
        // COMPANY's own capital in that product (still counted toward its 100%).
        Schema::create('product_investment_txns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index(); // no FK: matches the rest of the finance module
            $table->unsignedBigInteger('investor_id')->nullable()->index();
            $table->string('type', 20); // investment | withdrawal
            $table->string('withdrawal_reason', 20)->nullable(); // capital_return | other
            $table->decimal('amount', 14, 2);
            $table->date('transaction_date')->index();
            $table->unsignedBigInteger('financial_account_id');
            $table->unsignedBigInteger('ledger_entry_id')->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('status', 20)->default('posted')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 500)->nullable();
            $table->timestamps();

            $table->foreign('investor_id', 'pi_txn_investor_fk')->references('id')->on('investors')->restrictOnDelete();
            $table->foreign('financial_account_id', 'pi_txn_account_fk')->references('id')->on('financial_accounts')->restrictOnDelete();
            $table->foreign('ledger_entry_id', 'pi_txn_ledger_fk')->references('id')->on('ledger_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_investment_txns');
    }
};
