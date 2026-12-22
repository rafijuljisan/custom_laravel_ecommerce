<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('address_ai_status', 20)->nullable();
            $table->json('address_ai_data')->nullable();
            $table->timestamp('address_ai_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['address_ai_status', 'address_ai_data', 'address_ai_at']);
        });
    }
};
