# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-26-event-management-system/spec.md

> Created: 2025-09-26
> Version: 1.0.0

## Schema Changes

### Events Table (Existing - Modifications)

The events table already exists based on the comprehensive email system documentation. We need to ensure it has all required fields:

```sql
-- Ensure events table has these columns
ALTER TABLE events ADD COLUMN IF NOT EXISTS created_by INT;
ALTER TABLE events ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
ALTER TABLE events ADD COLUMN IF NOT EXISTS max_capacity INT DEFAULT NULL;
ALTER TABLE events ADD COLUMN IF NOT EXISTS description TEXT;

-- Add index for dashboard queries
CREATE INDEX IF NOT EXISTS idx_events_status_date ON events(status, event_date);
CREATE INDEX IF NOT EXISTS idx_events_created_by ON events(created_by);
```

### Email Jobs Table (Existing - Modifications)

Ensure email_jobs table supports the automated scheduling:

```sql
-- Add index for email processing queries
CREATE INDEX IF NOT EXISTS idx_email_jobs_scheduled_status ON email_jobs(scheduled_date, status);
CREATE INDEX IF NOT EXISTS idx_email_jobs_event_type ON email_jobs(event_id, email_type);
```

### Event Activity Log (New)

Track all status changes and modifications to events:

```sql
CREATE TABLE event_activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL, -- 'created', 'updated', 'cancelled', 'completed'
    previous_status VARCHAR(20),
    new_status VARCHAR(20),
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    INDEX idx_event_activity_event (event_id),
    INDEX idx_event_activity_user (user_id),
    INDEX idx_event_activity_created (created_at)
);
```

## Laravel Migration

Create migration file: `database/migrations/2025_09_26_000001_add_event_management_fields.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Modify events table
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('created_by')->nullable()->after('meeting_link');
            $table->text('description')->nullable()->after('name');
            $table->unsignedInteger('max_capacity')->nullable()->after('meeting_link');

            // Add indexes
            $table->index(['status', 'event_date'], 'idx_events_status_date');
            $table->index('created_by', 'idx_events_created_by');
        });

        // Add indexes to email_jobs
        Schema::table('email_jobs', function (Blueprint $table) {
            $table->index(['scheduled_date', 'status'], 'idx_email_jobs_scheduled_status');
            $table->index(['event_id', 'email_type'], 'idx_email_jobs_event_type');
        });

        // Create event activity log table
        Schema::create('event_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('event_id');
            $table->unsignedInteger('user_id');
            $table->string('action', 50);
            $table->string('previous_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('event_id')->references('id')->on('events')->onDelete('cascade');
            $table->index('event_id', 'idx_event_activity_event');
            $table->index('user_id', 'idx_event_activity_user');
            $table->index('created_at', 'idx_event_activity_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_activity_logs');

        Schema::table('email_jobs', function (Blueprint $table) {
            $table->dropIndex('idx_email_jobs_scheduled_status');
            $table->dropIndex('idx_email_jobs_event_type');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['created_by', 'description', 'max_capacity']);
            $table->dropIndex('idx_events_status_date');
            $table->dropIndex('idx_events_created_by');
        });
    }
};
```

## Rationale

### Events Table Modifications
- **created_by**: Track which admin created the event for accountability
- **description**: Allow detailed event descriptions for email templates
- **max_capacity**: Future-proof for capacity management features
- **Indexes**: Optimize dashboard queries filtering by status and date

### Email Jobs Indexing
- **scheduled_date + status**: Speed up cron job queries for pending emails
- **event_id + email_type**: Quick lookup of all emails for an event

### Event Activity Log
- **Audit Trail**: Complete history of all event modifications
- **Status Tracking**: Track status transitions for debugging
- **User Accountability**: Know who made each change
- **Metadata**: Store additional context for complex changes

## Performance Considerations

- Composite indexes on frequently queried column combinations
- JSON metadata field for flexibility without schema changes
- Foreign key cascades for data integrity
- Optimized for dashboard queries with 100+ events