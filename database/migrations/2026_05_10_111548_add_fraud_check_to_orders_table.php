<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fraud_status')->nullable()->after('notes');   // safe | suspicious | fraud
            $table->decimal('fraud_score', 5, 2)->nullable()->after('fraud_status'); // stores cancel_ratio 0-100.00
            $table->json('fraud_data')->nullable()->after('fraud_score');  // raw API response
            $table->timestamp('fraud_checked_at')->nullable()->after('fraud_data');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['fraud_status', 'fraud_score', 'fraud_data', 'fraud_checked_at']);
        });
    }
};
