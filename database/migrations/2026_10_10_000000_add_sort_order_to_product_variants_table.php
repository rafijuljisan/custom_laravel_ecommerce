<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('product_variants', 'sort_order')) {
            return;
        }

        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('stock_quantity');
        });

        // Backfill: keep each product's existing variants in their current (id) order.
        $counters = [];

        DB::table('product_variants')
            ->select('id', 'product_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$counters) {
                foreach ($rows as $row) {
                    $counters[$row->product_id] = ($counters[$row->product_id] ?? -1) + 1;

                    DB::table('product_variants')
                        ->where('id', $row->id)
                        ->update(['sort_order' => $counters[$row->product_id]]);
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('product_variants', 'sort_order')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
};
