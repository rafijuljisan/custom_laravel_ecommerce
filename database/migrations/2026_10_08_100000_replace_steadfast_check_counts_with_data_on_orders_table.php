<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('steadfast_check_data')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'steadfast_check_total',
                'steadfast_check_delivered',
                'steadfast_check_cancelled',
                'steadfast_check_reports',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('steadfast_check_total')->nullable();
            $table->unsignedInteger('steadfast_check_delivered')->nullable();
            $table->unsignedInteger('steadfast_check_cancelled')->nullable();
            $table->json('steadfast_check_reports')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('steadfast_check_data');
        });
    }
};
