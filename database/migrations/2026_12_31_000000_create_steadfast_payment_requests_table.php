<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('steadfast_payment_requests', function (Blueprint $table) {
            $table->id();
            $table->string('payment_request_id', 64)->unique();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('method', 100)->nullable();
            $table->string('status', 50)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('steadfast_payment_requests');
    }
};
