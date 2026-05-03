<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')
                  ->nullable()
                  ->default(null)
                  ->after('id')
                  ->constrained('categories')
                  ->nullOnDelete(); // if parent deleted, children become null (orphaned)
                  // use ->cascadeOnDelete() if you want children auto-deleted too
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn('parent_id');
        });
    }
};
