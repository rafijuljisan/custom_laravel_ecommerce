<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pi_profit_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->index();
            $table->date('effective_from')->index();
            $table->string('basis', 30)->default('contribution_margin'); // gross_margin | contribution_margin
            $table->boolean('loss_sharing')->default(false);
            $table->string('model', 30)->default('investor_first'); // extensible: investor_first (more later)
            $table->decimal('fixed_deduction_pct', 5, 2)->default(0); // taken off basis before the % split (Model C style)
            $table->string('capital_return_mode', 20)->default('none'); // none | on_exit | fixed_term — informational
            $table->string('notes', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'effective_from'], 'pi_profit_rules_product_date_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pi_profit_rules');
    }
};
