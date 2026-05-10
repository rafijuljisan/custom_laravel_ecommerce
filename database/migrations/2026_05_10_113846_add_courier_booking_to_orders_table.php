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
            $table->string('courier')->nullable()->after('tracking_url');           // steadfast | redx | pathao
            $table->string('consignment_id')->nullable()->after('courier');          // courier's internal ID
            $table->string('courier_status')->nullable()->after('consignment_id');   // in_review | delivered | cancelled etc.
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['courier', 'consignment_id', 'courier_status']);
        });
    }
};
