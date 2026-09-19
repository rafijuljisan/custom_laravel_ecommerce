<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bd_districts', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('name', 100);
            $table->string('bn_name', 100);
            $table->timestamps();
        });

        Schema::create('bd_upazilas', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('district_id');
            $table->string('name', 100);
            $table->string('bn_name', 100);
            $table->timestamps();

            $table->foreign('district_id')
                ->references('id')->on('bd_districts')
                ->cascadeOnDelete();

            $table->index('district_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bd_upazilas');
        Schema::dropIfExists('bd_districts');
    }
};
