<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('avatar')->nullable()->after('phone');
        // Adding an index if you plan to query by avatar status frequently
        $table->index('avatar');
    });
}

public function down()
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropIndex(['avatar']);
        $table->dropColumn('avatar');
    });
}
};
