<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            $table->string('fbc')->nullable()->after('user_agent');
            $table->string('fbp')->nullable()->after('fbc');
            $table->string('landing_url', 500)->nullable()->after('fbp');
        });
    }

    public function down(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            $table->dropColumn(['fbc', 'fbp', 'landing_url']);
        });
    }
};
