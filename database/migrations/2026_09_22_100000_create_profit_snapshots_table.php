<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_snapshots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('financial_period_id')->unique();

            $table->decimal('revenue', 14, 2)->default(0);
            $table->decimal('cogs', 14, 2)->default(0);
            $table->decimal('direct_expense', 14, 2)->default(0);
            $table->decimal('indirect_expense', 14, 2)->default(0);
            $table->decimal('gross_profit', 14, 2)->default(0);
            $table->decimal('net_profit', 14, 2)->default(0);

            $table->json('by_product')->nullable(); // frozen product-level breakdown for the Product P&L report
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('financial_period_id', 'profit_snapshots_period_fk')
                ->references('id')->on('financial_periods')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_snapshots');
    }
};
