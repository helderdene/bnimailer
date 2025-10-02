# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-29-user-data-isolation/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## Schema Modifications

### Add user_id to Existing Tables

#### Events Table
```sql
ALTER TABLE events ADD COLUMN user_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE events ADD CONSTRAINT fk_events_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
CREATE INDEX idx_events_user_created ON events(user_id, created_at);
```

#### Clients Table
```sql
ALTER TABLE clients ADD COLUMN user_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE clients ADD CONSTRAINT fk_clients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
CREATE INDEX idx_clients_user_email ON clients(user_id, email);
CREATE INDEX idx_clients_user_created ON clients(user_id, created_at);
```

#### Email Jobs Table
```sql
ALTER TABLE email_jobs ADD COLUMN user_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE email_jobs ADD CONSTRAINT fk_email_jobs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
CREATE INDEX idx_email_jobs_user_scheduled ON email_jobs(user_id, scheduled_at);
CREATE INDEX idx_email_jobs_user_status ON email_jobs(user_id, status);
```

#### Email Logs Table
```sql
ALTER TABLE email_logs ADD COLUMN user_id BIGINT UNSIGNED NOT NULL;
ALTER TABLE email_logs ADD CONSTRAINT fk_email_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
CREATE INDEX idx_email_logs_user_created ON email_logs(user_id, created_at);
```

### New Tables

#### Email Template Defaults Table
```sql
CREATE TABLE email_template_defaults (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    type ENUM('reminder_5_days', 'reminder_1_day', 'attendance_yes', 'attendance_no', 'follow_up') NOT NULL,
    variables JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_template_type (type)
);
```

#### Email Templates Table (User Customizations)
```sql
CREATE TABLE email_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    default_template_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    type VARCHAR(50) NOT NULL,
    variables JSON,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (default_template_id) REFERENCES email_template_defaults(id) ON DELETE SET NULL,
    INDEX idx_templates_user_type (user_id, type),
    INDEX idx_templates_user_active (user_id, is_active)
);
```

## Migration Strategy

### Laravel Migration Files Order
1. `2025_09_29_000001_add_user_id_to_events_table.php`
2. `2025_09_29_000002_add_user_id_to_clients_table.php`
3. `2025_09_29_000003_add_user_id_to_email_jobs_table.php`
4. `2025_09_29_000004_add_user_id_to_email_logs_table.php`
5. `2025_09_29_000005_create_email_template_defaults_table.php`
6. `2025_09_29_000006_create_email_templates_table.php`

### Data Migration Considerations
- For existing data: Assign all current records to the first admin user or a designated system user
- Run migrations in maintenance mode to prevent data inconsistencies
- Backup database before migration
- Verify foreign key constraints after migration

## Performance Optimizations

### Composite Indexes Rationale
- `(user_id, created_at)`: Optimizes user dashboard queries that show recent items
- `(user_id, email)`: Speeds up duplicate client checks within user scope
- `(user_id, scheduled_at)`: Improves queue job filtering for user-specific campaigns
- `(user_id, status)`: Enhances email job status filtering per user

### Query Patterns
- All SELECT queries will include `WHERE user_id = ?` condition
- JOIN operations will include user_id in join conditions
- Aggregate queries will GROUP BY user_id when needed

## Data Integrity Rules

### Cascading Deletes
- When a user is deleted, all related data is automatically removed
- Maintains referential integrity across all user-owned resources

### Unique Constraints
- Client emails are unique per user (not globally)
- Event names can be duplicated across users
- Template names are unique per user

### Default Values
- user_id cannot be NULL - every record must belong to a user
- No shared or "system" records in user-scoped tables