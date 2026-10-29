<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('steadfast_pickup_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('steadfast_pickup_id')->nullable()->unique();
            $table->unsignedBigInteger('address_id')->nullable();
            $table->unsignedBigInteger('police_station_id')->nullable();
            $table->string('pickup_location', 255)->nullable();
            $table->string('contact_number', 20)->nullable();
            $table->string('note', 500)->nullable();
            $table->unsignedInteger('estimated_qty')->nullable();
            $table->string('service_type', 50)->nullable();
            $table->smallInteger('req_status')->nullable();      // 0 = pending (Steadfast)
            $table->boolean('already_pending')->default(false);  // Steadfast answered 409 PICKUP_REQUEST_EXISTS
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable()->index();
            $table->timestamp('webhook_received_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('steadfast_pickup_requests');
    }
};
