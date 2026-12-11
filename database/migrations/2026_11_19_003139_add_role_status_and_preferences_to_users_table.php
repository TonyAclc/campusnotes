<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Every new column has a default (or is nullable) so existing
     * accounts become active students with the dark theme and newest-first sorting.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('student')->after('year_level')->index();
            $table->timestamp('suspended_at')->nullable()->after('role');
            $table->string('theme', 10)->default('dark')->after('suspended_at');
            $table->string('default_sort', 20)->default('newest')->after('theme');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'suspended_at', 'theme', 'default_sort']);
        });
    }
};
