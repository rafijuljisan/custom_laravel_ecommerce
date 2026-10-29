<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['orders', 'incomplete_orders'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('traffic_source', 40)->nullable()->index();
                $t->string('utm_source', 150)->nullable();
                $t->string('utm_medium', 150)->nullable();
                $t->string('utm_campaign', 150)->nullable();
                $t->string('utm_term', 150)->nullable();
                $t->string('utm_content', 150)->nullable();
                $t->string('utm_id', 150)->nullable();
                $t->string('fbclid', 255)->nullable();
                $t->string('gclid', 255)->nullable();
                $t->string('referrer_host', 120)->nullable();
                $t->string('last_touch_source', 40)->nullable();
                $t->json('last_touch')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn([
                    'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
                    'utm_content', 'utm_id', 'fbclid', 'gclid', 'referrer_host',
                    'last_touch_source', 'last_touch',
                ]);
            });
        }
    }
};
