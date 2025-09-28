<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the views if they exist (SQLite issue with ALTER TABLE on tables referenced by views)
        if (config('database.default') === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS attendance_statistics');
            DB::statement('DROP VIEW IF EXISTS monthly_attendance_trends');
            DB::statement('DROP VIEW IF EXISTS participant_engagement');
        }

        Schema::table('events', function (Blueprint $table) {
            // Recurrence pattern fields
            $table->enum('recurrence_pattern', ['none', 'weekly', 'bi-weekly', 'monthly'])
                ->default('none')
                ->after('meeting_link');

            $table->date('recurrence_end_date')
                ->nullable()
                ->after('recurrence_pattern');

            $table->unsignedBigInteger('parent_event_id')
                ->nullable()
                ->after('recurrence_end_date');

            // Cancellation fields
            $table->boolean('is_cancelled')
                ->default(false)
                ->after('attendance_updated_at');

            $table->text('cancellation_reason')
                ->nullable()
                ->after('is_cancelled');

            $table->timestamp('cancelled_at')
                ->nullable()
                ->after('cancellation_reason');

            // Modification tracking
            $table->json('modification_history')
                ->nullable()
                ->after('cancelled_at');

            $table->timestamp('last_modified_at')
                ->nullable()
                ->after('modification_history');

            // Indexes for performance
            $table->index('recurrence_pattern');
            $table->index('parent_event_id');
            $table->index('is_cancelled');
            $table->index(['recurrence_pattern', 'event_date']);

            // Foreign key constraint
            $table->foreign('parent_event_id')
                ->references('id')
                ->on('events')
                ->onDelete('set null');
        });

        // Recreate the views if they were dropped (SQLite)
        if (config('database.default') === 'sqlite') {
            DB::statement('
                CREATE VIEW attendance_statistics AS
                SELECT
                    e.id as event_id,
                    e.name as event_name,
                    e.event_date,
                    COUNT(DISTINCT c.id) as total_registered,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "attended" THEN c.id END) as total_attended,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "did_not_attend" THEN c.id END) as total_absent,
                    ROUND(
                        CAST(COUNT(DISTINCT CASE WHEN c.attendance_status = "attended" THEN c.id END) AS FLOAT) /
                        NULLIF(COUNT(DISTINCT c.id), 0) * 100,
                        2
                    ) as attendance_rate
                FROM events e
                LEFT JOIN clients c ON e.id = c.event_id
                GROUP BY e.id, e.name, e.event_date
            ');

            DB::statement('
                CREATE VIEW monthly_attendance_trends AS
                SELECT
                    strftime("%Y-%m", e.event_date) as month,
                    COUNT(DISTINCT e.id) as total_events,
                    COUNT(DISTINCT c.id) as total_participants,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "attended" THEN c.id END) as attended_count,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "did_not_attend" THEN c.id END) as absent_count
                FROM events e
                LEFT JOIN clients c ON e.id = c.event_id
                WHERE e.attendance_updated = 1
                GROUP BY strftime("%Y-%m", e.event_date)
            ');

            DB::statement('
                CREATE VIEW participant_engagement AS
                SELECT
                    c.id as participant_id,
                    c.name,
                    c.email,
                    COUNT(DISTINCT c.event_id) as total_events,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "attended" THEN c.event_id END) as attended_events,
                    COUNT(DISTINCT CASE WHEN c.attendance_status = "did_not_attend" THEN c.event_id END) as missed_events,
                    ROUND(
                        CAST(COUNT(DISTINCT CASE WHEN c.attendance_status = "attended" THEN c.event_id END) AS FLOAT) /
                        NULLIF(COUNT(DISTINCT c.event_id), 0) * 100,
                        2
                    ) as attendance_rate,
                    MAX(e.event_date) as last_event_date
                FROM clients c
                INNER JOIN events e ON c.event_id = e.id
                WHERE e.attendance_updated = 1
                GROUP BY c.id, c.name, c.email
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['parent_event_id']);

            // Drop indexes
            $table->dropIndex(['recurrence_pattern']);
            $table->dropIndex(['parent_event_id']);
            $table->dropIndex(['is_cancelled']);
            $table->dropIndex(['recurrence_pattern', 'event_date']);

            // Drop columns
            $table->dropColumn([
                'recurrence_pattern',
                'recurrence_end_date',
                'parent_event_id',
                'is_cancelled',
                'cancellation_reason',
                'cancelled_at',
                'modification_history',
                'last_modified_at',
            ]);
        });
    }
};