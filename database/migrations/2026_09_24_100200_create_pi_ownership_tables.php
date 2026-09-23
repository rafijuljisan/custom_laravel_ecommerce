<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versioned per-product ownership split. "auto" = derived from transaction totals;
        // "manual" = an explicit override. Either way, never edited in place.
        Schema::create('pi_ownership_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->date('effective_from')->index();
            $table->string('source', 10)->default('manual'); // auto | manual
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'effective_from'], 'pi_ownership_versions_product_date_unique');
        });

        Schema::create('pi_ownership_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ownership_version_id')->index();
            $table->unsignedBigInteger('investor_id')->nullable(); // null = company
            $table->decimal('percentage', 5, 2);
            $table->timestamps();

            $table->foreign('ownership_version_id', 'pi_ownership_alloc_version_fk')
                ->references('id')->on('pi_ownership_versions')->cascadeOnDelete();
            $table->foreign('investor_id', 'pi_ownership_alloc_investor_fk')
                ->references('id')->on('investors')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pi_ownership_allocations');
        Schema::dropIfExists('pi_ownership_versions');
    }
};
