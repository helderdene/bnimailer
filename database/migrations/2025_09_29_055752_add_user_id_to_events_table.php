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
        // Drop all views that depend on events table (SQLite limitation)
        DB::statement('DROP VIEW IF EXISTS attendance_statistics');
        DB::statement('DROP VIEW IF EXISTS monthly_attendance_trends');
        DB::statement('DROP VIEW IF EXISTS participant_engagement');

        // Get first user for existing data migration
        $firstUser = DB::table('users')->first();
        $defaultUserId = $firstUser ? $firstUser->id : 1;

        Schema::table('events', function (Blueprint $table) use ($defaultUserId) {
            // Add user_id column after id (nullable first for existing records)
            if (!Schema::hasColumn('events', 'user_id')) {
                $table->foreignId('user_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('users')
                      ->cascadeOnDelete();
            }

            // Add indexes for performance (check if they don't exist)
            if (!Schema::hasIndex('events', ['user_id', 'created_at'])) {
                $table->index(['user_id', 'created_at']);
            }
            if (!Schema::hasIndex('events', ['user_id', 'event_date'])) {
                $table->index(['user_id', 'event_date']);
            }
        });

        // Migrate existing data - assign to first user
        if (DB::table('events')->count() > 0) {
            DB::table('events')->update(['user_id' => $defaultUserId]);
        }

        // Now make user_id NOT NULL after data migration (if column exists)
        if (Schema::hasColumn('events', 'user_id')) {
            Schema::table('events', function (Blueprint $table) {
                $table->foreignId('user_id')->nullable(false)->change();
            });
        }

        // Recreate the attendance_statistics view with user_id
        DB::statement("
            CREATE VIEW attendance_statistics AS
            SELECT
                e.id as event_id,
                e.user_id as user_id,
                e.name as event_name,
                e.event_date,
                e.status,
                COUNT(DISTINCT c.id) as total_participants,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.id END) as attended_count,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'did_not_attend' THEN c.id END) as did_not_attend_count,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'pending' THEN c.id END) as pending_count,
                CASE
                    WHEN COUNT(DISTINCT c.id) > 0 THEN
                        ROUND(CAST(COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.id END) AS DECIMAL) /
                              COUNT(DISTINCT c.id) * 100, 1)
                    ELSE 0
                END as attendance_rate
            FROM events e
            LEFT JOIN clients c ON e.id = c.event_id
            GROUP BY e.id, e.user_id, e.name, e.event_date, e.status
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['user_id', 'event_date']);
            $table->dropColumn('user_id');
        });
    }
};