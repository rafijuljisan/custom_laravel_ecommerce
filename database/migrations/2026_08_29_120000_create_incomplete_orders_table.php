<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incomplete_orders', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->unique();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('city')->nullable();
            $table->string('postal_code')->nullable();
            $table->foreignId('shipping_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->json('cart_snapshot')->nullable();
            $table->decimal('subtotal', 10, 2)->nullable();
            $table->decimal('shipping_cost', 10, 2)->nullable();
            $table->decimal('total', 10, 2)->nullable();
            $table->enum('source', ['checkout', 'quick_checkout', 'landing'])->default('checkout');
            $table->string('landing_slug')->nullable();
            $table->enum('status', ['pending', 'recovered', 'abandoned'])->default('pending');
            $table->unsignedInteger('attempts')->default(1);
            $table->text('failed_reason')->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_activity_at']);
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incomplete_orders');
    }
};
