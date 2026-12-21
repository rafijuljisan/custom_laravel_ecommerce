<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            $table->text('staff_note')->nullable();
            $table->timestamp('staff_note_updated_at')->nullable();
            $table->timestamp('cart_edited_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            $table->dropColumn(['staff_note', 'staff_note_updated_at', 'cart_edited_at']);
        });
    }
};
