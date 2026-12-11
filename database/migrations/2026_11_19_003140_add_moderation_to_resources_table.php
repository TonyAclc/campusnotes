<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Existing notes stay visible because the status defaults to "published".
     */
    public function up(): void
    {
        Schema::table('resources', function (Blueprint $table) {
            $table->string('status', 20)->default('published')->after('file_size')->index();
            $table->text('moderation_note')->nullable()->after('status');
            $table->timestamp('moderated_at')->nullable()->after('moderation_note');
            $table->foreignId('moderated_by')->nullable()->after('moderated_at')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('resources', function (Blueprint $table) {
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'moderation_note', 'moderated_at']);
        });
    }
};
