# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-27-management-analytics-phase2/spec.md

> Created: 2025-09-27
> Version: 1.0.0

## Schema Changes

### Modified Tables

#### events table modifications
```sql
ALTER TABLE events ADD COLUMN recurrence_pattern ENUM('none', 'weekly', 'bi-weekly', 'monthly') DEFAULT 'none';
ALTER TABLE events ADD COLUMN recurrence_end_date DATE NULL;
ALTER TABLE events ADD COLUMN parent_event_id BIGINT UNSIGNED NULL;
ALTER TABLE events ADD COLUMN is_cancelled BOOLEAN DEFAULT FALSE;
ALTER TABLE events ADD COLUMN cancellation_reason TEXT NULL;
ALTER TABLE events ADD COLUMN cancelled_at TIMESTAMP NULL;

ALTER TABLE events ADD INDEX idx_recurrence_pattern (recurrence_pattern);
ALTER TABLE events ADD INDEX idx_parent_event (parent_event_id);
ALTER TABLE events ADD FOREIGN KEY (parent_event_id) REFERENCES events(id) ON DELETE SET NULL;
```

### New Tables

#### email_templates table
```sql
CREATE TABLE email_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    type ENUM('reminder_5_days', 'reminder_1_day', 'follow_up_attended', 'follow_up_not_attended', 'follow_up_1_day', 'event_cancelled', 'event_modified') NOT NULL,
    subject VARCHAR(500) NOT NULL,
    body TEXT NOT NULL,
    variables JSON NULL COMMENT 'Available template variables',
    is_active BOOLEAN DEFAULT TRUE,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_template_type (type),
    INDEX idx_template_slug (slug),
    INDEX idx_active_templates (is_active),
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### email_analytics table
```sql
CREATE TABLE email_analytics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_log_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NULL,
    participant_id BIGINT UNSIGNED NULL,
    template_id BIGINT UNSIGNED NULL,
    status ENUM('pending', 'sent', 'delivered', 'bounced', 'failed', 'retry') NOT NULL DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    failed_at TIMESTAMP NULL,
    retry_count INT DEFAULT 0,
    last_retry_at TIMESTAMP NULL,
    error_message TEXT NULL,
    metadata JSON NULL COMMENT 'Additional tracking data',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_status (status),
    INDEX idx_event_analytics (event_id),
    INDEX idx_participant_analytics (participant_id),
    INDEX idx_sent_date (sent_at),
    INDEX idx_retry_status (status, retry_count),
    FOREIGN KEY (email_log_id) REFERENCES email_logs(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL,
    FOREIGN KEY (participant_id) REFERENCES participants(id) ON DELETE SET NULL,
    FOREIGN KEY (template_id) REFERENCES email_templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Modifications to existing email_logs table
```sql
ALTER TABLE email_logs ADD COLUMN template_id BIGINT UNSIGNED NULL AFTER email_type;
ALTER TABLE email_logs ADD COLUMN analytics_id BIGINT UNSIGNED NULL;
ALTER TABLE email_logs ADD FOREIGN KEY (template_id) REFERENCES email_templates(id) ON DELETE SET NULL;
ALTER TABLE email_logs ADD FOREIGN KEY (analytics_id) REFERENCES email_analytics(id) ON DELETE SET NULL;
```

## Migrations

### Phase 1: Schema Updates
1. Create email_templates table
2. Create email_analytics table
3. Modify events table for recurrence support
4. Update email_logs table with template references

### Phase 2: Data Migration
1. Create default templates for existing email types
2. Backfill template_id in email_logs based on email_type
3. Generate analytics records for existing email_logs

### Phase 3: Cleanup
1. Add NOT NULL constraint to template_id after backfill
2. Create composite indexes for common query patterns
3. Analyze and optimize query performance

## Performance Considerations

### Indexing Strategy
- Composite index on email_analytics (event_id, status) for dashboard queries
- Covering index on events (recurrence_pattern, event_date) for recurring event queries
- Partial index on email_templates where is_active = true

### Data Retention
- No automatic purging of email_analytics data (indefinite retention as specified)
- Consider partitioning email_analytics table by year if data volume exceeds 1M records
- Implement archival strategy for events older than 2 years

### Query Optimization
- Use eager loading for template relationships to prevent N+1 queries
- Implement query result caching for analytics dashboard
- Use database views for complex analytics aggregations