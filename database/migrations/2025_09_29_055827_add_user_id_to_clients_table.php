<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop views that depend on clients table (SQLite limitation)
        DB::statement('DROP VIEW IF EXISTS attendance_statistics');

        // Get first user for existing data migration
        $firstUser = DB::table('users')->first();
        $defaultUserId = $firstUser ? $firstUser->id : 1;

        Schema::table('clients', function (Blueprint $table) {
            // Add user_id column after id (nullable first)
            if (!Schema::hasColumn('clients', 'user_id')) {
                $table->foreignId('user_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('users')
                      ->cascadeOnDelete();
            }

            // Add indexes for performance (check if they don't exist)
            if (!Schema::hasIndex('clients', ['user_id', 'email'])) {
                $table->index(['user_id', 'email']);
            }
            if (!Schema::hasIndex('clients', ['user_id', 'created_at'])) {
                $table->index(['user_id', 'created_at']);
            }
        });

        // Migrate existing data
        if (DB::table('clients')->count() > 0) {
            DB::table('clients')->update(['user_id' => $defaultUserId]);
        }

        // Update unique constraint to include user_id
        Schema::table('clients', function (Blueprint $table) {
            // SQLite doesn't support dropUnique well, so we'll handle it differently
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropUnique(['email', 'event_id']);
                $table->unique(['user_id', 'email', 'event_id'], 'clients_user_email_event_unique');
            }

            // Make user_id NOT NULL (if column exists)
            if (Schema::hasColumn('clients', 'user_id')) {
                $table->foreignId('user_id')->nullable(false)->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Drop new unique constraint and restore old one
            $table->dropUnique('clients_user_email_event_unique');
            $table->unique(['email', 'event_id']);

            // Drop indexes
            $table->dropIndex(['user_id', 'email']);
            $table->dropIndex(['user_id', 'created_at']);

            // Drop foreign key and column
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};