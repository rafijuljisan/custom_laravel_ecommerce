<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupon_cards', function (Blueprint $table) {
            $table->date('starts_at')->nullable()->after('customer_phone');
            $table->date('expires_at')->nullable()->after('starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('coupon_cards', function (Blueprint $table) {
            $table->dropColumn(['starts_at', 'expires_at']);
        });
    }
};
