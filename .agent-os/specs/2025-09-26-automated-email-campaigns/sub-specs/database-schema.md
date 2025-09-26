# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-26-automated-email-campaigns/spec.md

## New Tables

### email_campaigns
```sql
CREATE TABLE email_campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_id BIGINT UNSIGNED NOT NULL,
    campaign_type ENUM('reminder_5day', 'reminder_1day', 'attendance_based', 'follow_up') NOT NULL,
    status ENUM('scheduled', 'processing', 'completed', 'failed') DEFAULT 'scheduled',
    scheduled_at TIMESTAMP NOT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    INDEX idx_scheduled_status (scheduled_at, status),
    INDEX idx_event_campaign (event_id, campaign_type)
);
```

### email_logs
```sql
CREATE TABLE email_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    event_id BIGINT UNSIGNED NOT NULL,
    email_type VARCHAR(50) NOT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(500),
    status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    failed_at TIMESTAMP NULL,
    error_message TEXT NULL,
    metadata JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE SET NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    INDEX idx_client_emails (client_id, sent_at),
    INDEX idx_event_emails (event_id, email_type),
    INDEX idx_status_created (status, created_at)
);
```

## Modifications to Existing Tables

### events table
```sql
ALTER TABLE events
ADD COLUMN email_campaign_enabled BOOLEAN DEFAULT TRUE,
ADD COLUMN attendance_recorded_at TIMESTAMP NULL,
ADD INDEX idx_attendance_recorded (attendance_recorded_at);
```

### clients table
```sql
ALTER TABLE clients
ADD COLUMN email_preferences JSON NULL COMMENT 'Stores email opt-in/out preferences',
ADD COLUMN last_email_sent_at TIMESTAMP NULL,
ADD INDEX idx_email_active (email_preferences, last_email_sent_at);
```

## Migration Strategy

1. **Create email_campaigns table first** - No dependencies on other new tables
2. **Create email_logs table second** - Depends on email_campaigns
3. **Modify events table** - Add email campaign control flags
4. **Modify clients table** - Add email preference tracking
5. **Seed initial data** - Set default email preferences for existing clients

## Rationale

- **email_campaigns table**: Tracks high-level campaign scheduling and status, allowing bulk management of email batches
- **email_logs table**: Provides granular tracking of individual emails for delivery confirmation and debugging
- **Separate campaign and log tables**: Enables efficient querying of both campaign-level metrics and individual email status
- **JSON metadata fields**: Flexible storage for email service provider responses and custom tracking data
- **Comprehensive indexes**: Optimized for common queries like finding pending emails, checking client email history, and campaign reporting
- **Foreign key constraints**: Maintains referential integrity while allowing campaigns to persist even if related records are deleted (SET NULL strategy)