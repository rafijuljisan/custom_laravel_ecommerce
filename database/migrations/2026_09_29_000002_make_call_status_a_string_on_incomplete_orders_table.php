<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Works whether call_status is currently an ENUM or already a string.
        // Existing values (not_called, answered, no_answer, ...) are preserved.
        DB::statement("ALTER TABLE `incomplete_orders` MODIFY `call_status` VARCHAR(30) NULL DEFAULT 'not_called'");
    }

    public function down(): void
    {
        // Intentionally empty: reverting to an ENUM would reject the newer statuses.
    }
};
