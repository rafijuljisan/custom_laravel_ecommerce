<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('courier_delivery_fee', 10, 2)->nullable()->after('courier_status');
            $table->decimal('courier_cod_fee', 10, 2)->nullable()->after('courier_delivery_fee');
            $table->decimal('courier_collected_amount', 10, 2)->nullable()->after('courier_cod_fee');
            // null = not finished yet, unpaid = finished and awaiting payout, paid = courier paid you
            $table->string('courier_payout_status', 20)->nullable()->after('courier_collected_amount');
            $table->string('courier_invoice_id', 100)->nullable()->after('courier_payout_status');
            $table->timestamp('courier_paid_at')->nullable()->after('courier_invoice_id');

            $table->index('courier_payout_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['courier_payout_status']);
            $table->dropColumn([
                'courier_delivery_fee', 'courier_cod_fee', 'courier_collected_amount',
                'courier_payout_status', 'courier_invoice_id', 'courier_paid_at',
            ]);
        });
    }
};
