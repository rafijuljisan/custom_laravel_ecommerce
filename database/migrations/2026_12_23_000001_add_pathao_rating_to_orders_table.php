<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pathao_rating', 50)->nullable();
            $table->timestamp('pathao_checked_at')->nullable();
            $table->string('pathao_check_error')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['pathao_rating', 'pathao_checked_at', 'pathao_check_error']);
        });
    }
};
