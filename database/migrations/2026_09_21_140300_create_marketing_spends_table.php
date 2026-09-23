<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_spends', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->foreignId('marketing_campaign_id')->constrained('marketing_campaigns')->restrictOnDelete();
            $table->foreignId('allocation_version_id')->constrained('marketing_campaign_allocation_versions')->restrictOnDelete();
            $table->date('spend_date')->index();
            $table->decimal('amount', 14, 2);
            $table->decimal('amount_usd', 14, 2)->nullable(); // reference only, never posted
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->string('reference', 100)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('status', 20)->default('posted')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_spends');
    }
};
