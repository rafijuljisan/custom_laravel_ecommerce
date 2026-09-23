<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profit_rule_versions', function (Blueprint $table) {
            $table->id();
            $table->date('effective_from')->unique();
            $table->decimal('reinvestment_pct', 5, 2)->default(0);
            $table->decimal('reserve_pct', 5, 2)->default(0);
            $table->decimal('distributable_pct', 5, 2)->default(100);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->foreign('created_by', 'profit_rule_versions_created_by_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profit_rule_versions');
    }
};
