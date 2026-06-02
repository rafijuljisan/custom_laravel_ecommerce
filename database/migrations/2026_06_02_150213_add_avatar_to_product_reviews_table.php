<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    // AFTER (Inside your new migration file)
    public function up(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('reviewer_name');
        });
    }

    public function down(): void
    {
        Schema::table('product_reviews', function (Blueprint $table) {
            $table->dropColumn('avatar');
        });
    }
};
