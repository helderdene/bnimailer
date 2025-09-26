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
        // Add composite index on clients table for attendance queries
        Schema::table('clients', function (Blueprint $table) {
            if (!Schema::hasIndex('clients', 'clients_event_attendance_index')) {
                $table->index(['event_id', 'attendance_status'], 'clients_event_attendance_index');
            }
        });

        // Add index on events table for date-range queries
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasIndex('events', 'events_event_date_index')) {
                $table->index('event_date', 'events_event_date_index');
            }
            if (!Schema::hasIndex('events', 'events_status_date_index')) {
                $table->index(['status', 'event_date'], 'events_status_date_index');
            }
        });

        // Create a view for attendance statistics
        DB::statement('DROP VIEW IF EXISTS attendance_statistics');
        DB::statement("
            CREATE VIEW attendance_statistics AS
            SELECT
                e.id as event_id,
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
            GROUP BY e.id, e.name, e.event_date, e.status
        ");

        // Create a view for monthly attendance trends
        DB::statement('DROP VIEW IF EXISTS monthly_attendance_trends');
        DB::statement("
            CREATE VIEW monthly_attendance_trends AS
            SELECT
                DATE_FORMAT(e.event_date, '%Y-%m') as month,
                COUNT(DISTINCT e.id) as total_events,
                COUNT(DISTINCT c.id) as total_participants,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.id END) as total_attended,
                CASE
                    WHEN COUNT(DISTINCT c.id) > 0 THEN
                        ROUND(CAST(COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.id END) AS DECIMAL) /
                              COUNT(DISTINCT c.id) * 100, 1)
                    ELSE 0
                END as avg_attendance_rate
            FROM events e
            LEFT JOIN clients c ON e.id = c.event_id
            WHERE e.status = 'completed'
            GROUP BY DATE_FORMAT(e.event_date, '%Y-%m')
        ");

        // Create a view for participant engagement metrics
        DB::statement('DROP VIEW IF EXISTS participant_engagement');
        DB::statement("
            CREATE VIEW participant_engagement AS
            SELECT
                c.email,
                c.name,
                COUNT(DISTINCT c.event_id) as events_registered,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.event_id END) as events_attended,
                COUNT(DISTINCT CASE WHEN c.attendance_status = 'did_not_attend' THEN c.event_id END) as events_missed,
                CASE
                    WHEN COUNT(DISTINCT c.event_id) > 0 THEN
                        ROUND(CAST(COUNT(DISTINCT CASE WHEN c.attendance_status = 'attended' THEN c.event_id END) AS DECIMAL) /
                              COUNT(DISTINCT c.event_id) * 100, 1)
                    ELSE 0
                END as personal_attendance_rate,
                MAX(e.event_date) as last_event_date
            FROM clients c
            JOIN events e ON c.event_id = e.id
            WHERE e.status = 'completed'
            GROUP BY c.email, c.name
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop views
        DB::statement('DROP VIEW IF EXISTS attendance_statistics');
        DB::statement('DROP VIEW IF EXISTS monthly_attendance_trends');
        DB::statement('DROP VIEW IF EXISTS participant_engagement');

        // Drop indexes
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('clients_event_attendance_index');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_event_date_index');
            $table->dropIndex('events_status_date_index');
        });
    }
};