<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('previous_status', 40)->nullable()->after('status')
                ->comment('Status to restore when an on_hold order is released.');
            $table->timestamp('ship_after')->nullable()->after('previous_status')
                ->comment('When to release a "scheduled" order back to pending.');
            $table->string('hold_reason')->nullable()->after('ship_after');
        });

        // Widens the status column so longer values (e.g. "assigned_for_delivery",
        // 22 chars) fit. Requires `composer require doctrine/dbal` for ->change()
        // to work. Skip this block if your `status` column is already varchar(40)+.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('status', 40)->default('pending')->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['previous_status', 'ship_after', 'hold_reason']);
        });
    }
};
