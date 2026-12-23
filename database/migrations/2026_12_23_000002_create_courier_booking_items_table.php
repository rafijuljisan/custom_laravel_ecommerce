<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_booking_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->index();
            $table->unsignedBigInteger('order_id')->index();
            $table->string('order_number', 50);
            $table->unsignedBigInteger('user_id')->index();
            $table->string('status', 20)->default('queued');
            $table->string('message', 500)->nullable();
            $table->json('options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_booking_items');
    }
};
