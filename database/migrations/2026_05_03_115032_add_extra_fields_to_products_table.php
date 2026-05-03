<?php

// ============================================================
// MIGRATION 1: Add new columns to products table
// File: database/migrations/xxxx_add_extra_fields_to_products_table.php
// Run: php artisan make:migration add_extra_fields_to_products_table
// ============================================================

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('sort_order')->default(0)->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([ 'sort_order']);
        });
    }
};
