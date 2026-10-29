<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fb_capi_events', function (Blueprint $table) {
            $table->string('platform', 20)->default('facebook')->index();
        });

        // Facebook and TikTok rows share one event_id for the same action.
        // If event_id was unique, drop that and keep a plain lookup index.
        try {
            Schema::table('fb_capi_events', function (Blueprint $table) {
                $table->dropUnique('fb_capi_events_event_id_unique');
            });
        } catch (\Throwable $e) {
            // No unique index on event_id — nothing to do.
        }

        try {
            Schema::table('fb_capi_events', function (Blueprint $table) {
                $table->index('event_id', 'fb_capi_events_event_id_lookup');
            });
        } catch (\Throwable $e) {
            // An index already exists.
        }

        foreach (['orders', 'incomplete_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('ttclid', 500)->nullable()->after('fbp');
                $table->string('ttp', 255)->nullable()->after('ttclid');
            });
        }
    }

    public function down(): void
    {
        foreach (['orders', 'incomplete_orders'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['ttclid', 'ttp']);
            });
        }

        Schema::table('fb_capi_events', function (Blueprint $table) {
            $table->dropIndex(['platform']);
            $table->dropColumn('platform');
        });
    }
};
