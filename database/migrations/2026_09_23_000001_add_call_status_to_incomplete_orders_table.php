<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            // Structured outcome of the last call attempt, distinct from the free-text
            // 'failed_reason' column (which describes why checkout failed, not what
            // happened when staff tried to reach the customer).
            $table->string('call_status')->nullable()->after('attempts');
            $table->timestamp('call_status_updated_at')->nullable()->after('call_status');
            $table->foreignId('call_status_updated_by')->nullable()->after('call_status_updated_at')
                  ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('incomplete_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('call_status_updated_by');
            $table->dropColumn(['call_status', 'call_status_updated_at']);
        });
    }
};
