<?php

use App\Services\RepeatOrderGuard;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('phone_key', 10)->nullable();
            $table->string('device_id', 36)->nullable();
            $table->index(['phone_key', 'created_at']);
            $table->index(['device_id', 'created_at']);
        });

        DB::table('orders')
            ->select('id', 'customer_phone')
            ->whereNotNull('customer_phone')
            ->chunkById(500, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['phone_key' => RepeatOrderGuard::phoneKey($order->customer_phone)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['phone_key', 'created_at']);
            $table->dropIndex(['device_id', 'created_at']);
            $table->dropColumn(['phone_key', 'device_id']);
        });
    }
};
