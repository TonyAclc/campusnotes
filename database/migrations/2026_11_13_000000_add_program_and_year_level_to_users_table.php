<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Both columns are nullable so existing accounts keep working.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('program')->nullable()->after('email');
            $table->string('year_level', 20)->nullable()->after('program');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['program', 'year_level']);
        });
    }
};
