<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_distributions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('financial_period_id')->index();
            $table->unsignedBigInteger('profit_rule_version_id');
            $table->unsignedBigInteger('ownership_version_id');
            $table->decimal('net_profit', 14, 2);
            $table->decimal('reinvestment_amount', 14, 2)->default(0);
            $table->decimal('reserve_amount', 14, 2)->default(0);
            $table->decimal('distributable_amount', 14, 2)->default(0);
            $table->string('status', 20)->default('posted')->index(); // posted | reversed
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('reversed_by')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->string('reverse_reason', 500)->nullable();
            $table->timestamps();

            // One POSTED distribution per period is enforced in the service (a partial unique
            // index isn't portable); this plain index just makes that lookup fast.
            $table->index(['financial_period_id', 'status']);

            $table->foreign('financial_period_id', 'profit_distributions_period_fk')
                ->references('id')->on('financial_periods')->restrictOnDelete();
            $table->foreign('profit_rule_version_id', 'profit_distributions_rule_fk')
                ->references('id')->on('profit_rule_versions')->restrictOnDelete();
            $table->foreign('ownership_version_id', 'profit_distributions_ownership_fk')
                ->references('id')->on('ownership_versions')->restrictOnDelete();
        });

        Schema::create('profit_distribution_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('profit_distribution_id')->index();
            $table->unsignedBigInteger('business_owner_id')->index();
            $table->decimal('percentage', 5, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamps();

            $table->foreign('profit_distribution_id', 'profit_dist_items_dist_fk')
                ->references('id')->on('profit_distributions')->cascadeOnDelete();
            $table->foreign('business_owner_id', 'profit_dist_items_owner_fk')
                ->references('id')->on('business_owners')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_distribution_items');
        Schema::dropIfExists('profit_distributions');
    }
};
