<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->string('code_mode', 10)->default('shared')->after('code');
            $table->string('scope', 10)->default('order')->after('code_mode');
            $table->date('starts_at')->nullable()->after('min_spend');
            $table->json('card_texts')->nullable()->after('is_active');
        });

        Schema::create('coupon_product', function (Blueprint $table) {
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['coupon_id', 'product_id']);
        });

        Schema::create('coupon_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->string('code', 60)->nullable()->unique(); // null = uses the shared coupon code
            $table->unsignedBigInteger('order_id')->nullable(); // order the card was printed for
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->unsignedBigInteger('redeemed_order_id')->nullable()->index();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
            $table->unique(['coupon_id', 'order_id']);
        });

        Schema::create('coupon_card_backgrounds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('path');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('coupon_id')->nullable()->index();
            $table->string('coupon_code', 60)->nullable();
            $table->decimal('coupon_discount', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['coupon_id']);
            $table->dropColumn(['coupon_id', 'coupon_code', 'coupon_discount']);
        });

        Schema::dropIfExists('coupon_card_backgrounds');
        Schema::dropIfExists('coupon_cards');
        Schema::dropIfExists('coupon_product');

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['name', 'code_mode', 'scope', 'starts_at', 'card_texts']);
        });
    }
};
