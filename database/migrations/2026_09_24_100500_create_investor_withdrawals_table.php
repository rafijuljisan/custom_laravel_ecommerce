<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investor_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('investor_id')->index();
            $table->date('withdrawal_date')->index();
            $table->decimal('amount', 14, 2);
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

            $table->foreign('investor_id', 'investor_wd_investor_fk')->references('id')->on('investors')->restrictOnDelete();
            $table->foreign('financial_account_id', 'investor_wd_account_fk')->references('id')->on('financial_accounts')->restrictOnDelete();
            $table->foreign('ledger_entry_id', 'investor_wd_ledger_fk')->references('id')->on('ledger_entries')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investor_withdrawals');
    }
};
