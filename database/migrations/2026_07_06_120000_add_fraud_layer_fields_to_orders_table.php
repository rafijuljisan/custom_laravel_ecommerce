<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->after('notes');
            $table->string('user_agent')->nullable()->after('ip_address');
            $table->boolean('is_flagged')->default(false)->after('user_agent');
            $table->json('flag_reasons')->nullable()->after('is_flagged');

            $table->index('ip_address');
            $table->index('is_flagged');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['ip_address']);
            $table->dropIndex(['is_flagged']);
            $table->dropColumn(['ip_address', 'user_agent', 'is_flagged', 'flag_reasons']);
        });
    }
};
