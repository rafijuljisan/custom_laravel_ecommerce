<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fbc', 255)->nullable()->after('fb_event_id');
            $table->string('fbp', 255)->nullable()->after('fbc');
            $table->string('landing_url', 500)->nullable()->after('fbp');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['fbc', 'fbp', 'landing_url']);
        });
    }
};
