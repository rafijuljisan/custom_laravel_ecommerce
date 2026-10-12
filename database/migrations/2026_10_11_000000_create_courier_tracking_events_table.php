<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('courier', 30)->default('steadfast');
            $table->text('message');
            $table->string('message_hash', 40);
            $table->timestamp('event_at')->nullable();
            $table->string('derived_status', 40)->nullable();
            $table->timestamps();

            // Webhook retries can never insert the same event twice.
            $table->unique(['order_id', 'message_hash']);
            $table->index(['order_id', 'event_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_tracking_events');
    }
};
