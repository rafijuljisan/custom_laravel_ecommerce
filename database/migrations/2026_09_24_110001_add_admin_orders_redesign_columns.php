<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // #2 — sales channel badge ("Online Store" / "Facebook Shop" / "Manual")
            $table->enum('sales_channel', ['online_store', 'facebook_shop', 'manual'])
                ->default('online_store')
                ->after('landing_url');

            // #4 — address verification toggle in the quick-view drawer
            $table->timestamp('address_verified_at')->nullable()->after('is_flagged');

            // #5 — warehouse / bin location note shown in Fulfillment Operations
            $table->string('warehouse_note', 255)->nullable()->after('address_verified_at');

            // "Call to Confirm" tracking (replaces the OTP/SMS buttons we dropped)
            $table->timestamp('call_confirmed_at')->nullable()->after('warehouse_note');
            $table->foreignId('call_confirmed_by')
                ->nullable()
                ->after('call_confirmed_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('shipping_zones', function (Blueprint $table) {
            // #6 — per-zone default courier, used for the "Suggested: X" hint
            $table->enum('default_courier', ['steadfast', 'pathao', 'redx', 'carrybee'])
                ->nullable()
                ->after('per_kg_charge');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('call_confirmed_by');
            $table->dropColumn([
                'sales_channel',
                'address_verified_at',
                'warehouse_note',
                'call_confirmed_at',
            ]);
        });

        Schema::table('shipping_zones', function (Blueprint $table) {
            $table->dropColumn('default_courier');
        });
    }
};
