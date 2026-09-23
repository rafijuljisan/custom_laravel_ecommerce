<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A new "version" is inserted every time the split is edited — never updated in
        // place — so a spend logged for an earlier date still uses the mix that was true then.
        // Table (and FK) names kept short: MySQL rejects identifiers over 64 chars, and
        // "marketing_campaign_allocation_versions_marketing_campaign_id_foreign" exceeds it.
        Schema::create('mkt_campaign_alloc_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('marketing_campaign_id')->index();
            $table->date('effective_from')->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['marketing_campaign_id', 'effective_from'], 'mkt_alloc_versions_campaign_date_unique');

            $table->foreign('marketing_campaign_id', 'mkt_alloc_versions_campaign_fk')
                ->references('id')->on('marketing_campaigns')->cascadeOnDelete();

            $table->foreign('created_by', 'mkt_alloc_versions_created_by_fk')
                ->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('mkt_campaign_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allocation_version_id')->index();
            $table->unsignedBigInteger('product_id')->index();
            $table->decimal('percentage', 5, 2);
            $table->timestamps();

            $table->foreign('allocation_version_id', 'mkt_allocations_version_fk')
                ->references('id')->on('mkt_campaign_alloc_versions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkt_campaign_allocations');
        Schema::dropIfExists('mkt_campaign_alloc_versions');
    }
};
