<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A new version each time the ownership split changes — never edited in place,
        // so a distribution for an earlier period always uses the split that was true then.
        Schema::create('ownership_versions', function (Blueprint $table) {
            $table->id();
            $table->date('effective_from')->unique();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->foreign('created_by', 'ownership_versions_created_by_fk')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('ownership_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ownership_version_id')->index();
            $table->unsignedBigInteger('business_owner_id')->index();
            $table->decimal('percentage', 5, 2);
            $table->timestamps();

            $table->foreign('ownership_version_id', 'ownership_allocations_version_fk')
                ->references('id')->on('ownership_versions')->cascadeOnDelete();
            $table->foreign('business_owner_id', 'ownership_allocations_owner_fk')
                ->references('id')->on('business_owners')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ownership_allocations');
        Schema::dropIfExists('ownership_versions');
    }
};
