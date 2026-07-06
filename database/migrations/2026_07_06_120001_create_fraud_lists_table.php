<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fraud_lists', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['phone', 'address']);
            $table->string('value');
            $table->enum('list_type', ['blacklist', 'whitelist']);
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'value']);
            $table->index(['list_type', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fraud_lists');
    }
};
