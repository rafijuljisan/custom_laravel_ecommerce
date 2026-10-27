<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('show_on_menu')->default(false)->after('is_active');
            $table->unsignedInteger('sort_order')->default(0)->after('show_on_menu');
            $table->index(['parent_id', 'sort_order']);
        });

        // Backfill: keep the current alphabetical order as the starting priority.
        $parentIds = DB::table('categories')
            ->whereNull('parent_id')
            ->orderBy('name')
            ->pluck('id');

        foreach ($parentIds as $index => $id) {
            DB::table('categories')->where('id', $id)->update(['sort_order' => $index + 1]);
        }

        $childrenByParent = DB::table('categories')
            ->whereNotNull('parent_id')
            ->orderBy('name')
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');

        foreach ($childrenByParent as $children) {
            foreach ($children->values() as $index => $child) {
                DB::table('categories')->where('id', $child->id)->update(['sort_order' => $index + 1]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['parent_id', 'sort_order']);
            $table->dropColumn(['show_on_menu', 'sort_order']);
        });
    }
};
