<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per visit (a visit ends after 30 minutes of inactivity).
        Schema::create('visit_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_key', 32)->unique();
            $table->string('visitor_key', 32)->index();
            $table->string('source', 60)->default('Direct');
            $table->string('medium', 20)->default('direct');
            $table->string('referrer_host', 120)->nullable();
            $table->string('landing_path', 255)->nullable();
            $table->string('current_path', 255)->nullable();
            $table->string('device', 10)->default('desktop');
            $table->string('browser', 40)->default('Other');
            $table->string('os', 20)->default('Other');
            $table->char('country', 2)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedInteger('page_views')->default(0);
            $table->timestamp('started_at')->index();
            $table->timestamp('last_seen_at')->index();
        });

        // One row per page view.
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('visit_session_id')->index();
            $table->string('visitor_key', 32);
            $table->string('path', 255);
            $table->string('title', 160)->nullable();
            $table->timestamp('created_at');

            $table->index(['created_at', 'visitor_key']);
            $table->index(['created_at', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
        Schema::dropIfExists('visit_sessions');
    }
};
