<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            return; // already exists, skip
        }
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // e.g. products.create
            $table->string('module');         // e.g. products
            $table->string('action');         // e.g. create
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('permissions'); }
};
