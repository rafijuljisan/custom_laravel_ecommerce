<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_payout_checks', function (Blueprint $table) {
            $table->id();
            $table->string('payment_key', 40)->unique();
            $table->string('payment_id', 60);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('paid_at', 40)->nullable();
            $table->unsignedInteger('parcel_count')->default(0);
            $table->json('issues')->nullable();
            $table->json('ignored')->nullable();
            $table->string('check_error')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_payout_checks');
    }
};
