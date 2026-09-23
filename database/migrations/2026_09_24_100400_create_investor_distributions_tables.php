<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investor_distributions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->unsignedBigInteger('financial_period_id')->index();
            $table->unsignedBigInteger('pi_profit_rule_id');
            $table->unsignedBigInteger('ownership_version_id');
            $table->string('basis_used', 30);
            $table->decimal('basis_amount', 14, 2);
            $table->decimal('fixed_deduction_amount', 14, 2)->default(0);
            $table->decimal('investor_pool_amount', 14, 2)->default(0);
            $table->decimal('business_remainder_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('posted')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'financial_period_id', 'status'], 'investor_dist_lookup_idx');

            $table->foreign('financial_period_id', 'investor_dist_period_fk')
                ->references('id')->on('financial_periods')->restrictOnDelete();
            $table->foreign('pi_profit_rule_id', 'investor_dist_rule_fk')
                ->references('id')->on('pi_profit_rules')->restrictOnDelete();
            $table->foreign('ownership_version_id', 'investor_dist_ownership_fk')
                ->references('id')->on('pi_ownership_versions')->restrictOnDelete();
        });

        Schema::create('investor_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('investor_distribution_id')->index();
            $table->unsignedBigInteger('investor_id')->nullable(); // null = company's own share (informational, no ledger entry)
            $table->decimal('percentage', 5, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->foreign('investor_distribution_id', 'investor_dist_items_dist_fk')
                ->references('id')->on('investor_distributions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investor_distribution_items');
        Schema::dropIfExists('investor_distributions');
    }
};
