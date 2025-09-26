# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-27-attendance-tracking-enhancements/spec.md

> Created: 2025-09-27
> Version: 1.0.0

## Schema Changes

### New Indexes

#### clients table
```sql
-- Composite index for faster attendance queries
CREATE INDEX idx_clients_event_attendance ON clients(event_id, attendance_status);

-- Index for participant history lookups
CREATE INDEX idx_clients_email ON clients(email);
```

#### events table
```sql
-- Index for date range queries
CREATE INDEX idx_events_date ON events(event_date);

-- Index for attendance recorded status
CREATE INDEX idx_events_attendance_recorded ON events(attendance_recorded_at);
```

### New Tables

#### attendance_analytics_cache
```sql
CREATE TABLE attendance_analytics_cache (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    metric_type VARCHAR(50) NOT NULL,
    date_from DATE NOT NULL,
    date_to DATE NOT NULL,
    metric_value JSON NOT NULL,
    calculated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,

    INDEX idx_analytics_cache_lookup (metric_type, date_from, date_to),
    INDEX idx_analytics_cache_expiry (expires_at)
);
```

### New Views

#### v_attendance_summary
```sql
CREATE VIEW v_attendance_summary AS
SELECT
    e.id as event_id,
    e.name as event_name,
    e.event_date,
    e.attendance_recorded_at,
    COUNT(DISTINCT c.id) as total_registered,
    COUNT(DISTINCT CASE WHEN c.attendance_status = 'present' THEN c.id END) as total_present,
    COUNT(DISTINCT CASE WHEN c.attendance_status = 'absent' THEN c.id END) as total_absent,
    ROUND(
        COUNT(DISTINCT CASE WHEN c.attendance_status = 'present' THEN c.id END) * 100.0 /
        NULLIF(COUNT(DISTINCT c.id), 0), 2
    ) as attendance_rate
FROM events e
LEFT JOIN clients c ON e.id = c.event_id
WHERE e.attendance_recorded_at IS NOT NULL
GROUP BY e.id, e.name, e.event_date, e.attendance_recorded_at;
```

#### v_participant_history
```sql
CREATE VIEW v_participant_history AS
SELECT
    c.email as participant_email,
    c.name as participant_name,
    e.name as event_name,
    e.event_date,
    c.attendance_status,
    c.registered_at,
    e.attendance_recorded_at
FROM clients c
INNER JOIN events e ON c.event_id = e.id
WHERE e.attendance_recorded_at IS NOT NULL
ORDER BY e.event_date DESC, c.email;
```

## Migration Files

### Create migration for indexes
```bash
php artisan make:migration add_attendance_tracking_indexes
```

Migration content:
```php
public function up()
{
    Schema::table('clients', function (Blueprint $table) {
        $table->index(['event_id', 'attendance_status'], 'idx_clients_event_attendance');
        $table->index('email', 'idx_clients_email');
    });

    Schema::table('events', function (Blueprint $table) {
        $table->index('event_date', 'idx_events_date');
        $table->index('attendance_recorded_at', 'idx_events_attendance_recorded');
    });
}
```

### Create migration for analytics cache table
```bash
php artisan make:migration create_attendance_analytics_cache_table
```

### Create migration for database views
```bash
php artisan make:migration create_attendance_summary_views
```

## Rationale

### Index Decisions
- **Composite index on clients(event_id, attendance_status)**: Optimizes the most common query pattern for attendance reports
- **Index on clients(email)**: Speeds up individual participant history lookups
- **Index on events(event_date)**: Enables fast date range filtering for historical reports
- **Index on events(attendance_recorded_at)**: Quickly identifies events with completed attendance

### Cache Table
- **attendance_analytics_cache**: Stores pre-calculated metrics to avoid expensive real-time calculations
- JSON column for flexible metric storage without schema changes
- Automatic expiry handling for cache invalidation

### Database Views
- **v_attendance_summary**: Provides pre-aggregated attendance data for faster dashboard rendering
- **v_participant_history**: Simplifies queries for individual attendance records
- Views reduce application-level complexity and improve query performance

## Performance Considerations

- Indexes add minimal overhead to write operations but significantly improve read performance
- Views are read-only and automatically updated when underlying tables change
- Cache table reduces load on main tables during analytics calculations
- Expected 5-10x improvement in query performance for attendance reports

## Data Integrity Rules

- Attendance status must be one of: 'present', 'absent', or NULL
- Analytics cache expires after 1 hour to ensure data freshness
- Views automatically maintain consistency with source tables
- Foreign key constraints remain unchanged to preserve referential integrity