# Database Schema

This is the database schema implementation for the spec detailed in @.agent-os/specs/2025-09-28-queue-monitoring-system/spec.md

> Created: 2025-09-28
> Version: 2.0.0 (Horizon Integration)

## Overview

With Laravel Horizon, most queue monitoring data is stored in Redis. This schema focuses on custom alerting, configuration, and supplementary tracking that complements Horizon's built-in capabilities.

## New Tables

### horizon_alert_rules
Defines custom alert rules for email campaign monitoring.

```sql
CREATE TABLE horizon_alert_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_name VARCHAR(100) NOT NULL UNIQUE,
    rule_type ENUM('queue_size', 'failure_rate', 'processing_time', 'job_specific') NOT NULL,
    queue_name VARCHAR(255) DEFAULT NULL,
    job_class VARCHAR(255) DEFAULT NULL,
    threshold_value DECIMAL(10,2) NOT NULL,
    comparison_operator ENUM('>', '<', '>=', '<=', '=') DEFAULT '>',
    time_window_minutes INTEGER DEFAULT 5,
    enabled BOOLEAN DEFAULT TRUE,
    alert_email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_enabled (enabled),
    INDEX idx_rule_type (rule_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### horizon_alert_history
Records triggered alerts and their resolution status.

```sql
CREATE TABLE horizon_alert_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    alert_rule_id BIGINT UNSIGNED NOT NULL,
    triggered_at TIMESTAMP NOT NULL,
    resolved_at TIMESTAMP NULL,
    alert_details JSON,
    notification_sent BOOLEAN DEFAULT FALSE,
    notification_sent_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_triggered (triggered_at),
    INDEX idx_resolved (resolved_at),
    FOREIGN KEY (alert_rule_id) REFERENCES horizon_alert_rules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### email_job_tags
Maps email jobs to their associated tags for Horizon filtering.

```sql
CREATE TABLE email_job_tags (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id VARCHAR(255) NOT NULL,
    event_id BIGINT UNSIGNED,
    campaign_type ENUM('pre-event-5d', 'pre-event-1d', 'post-event', 'follow-up') NOT NULL,
    priority ENUM('low', 'normal', 'high', 'critical') DEFAULT 'normal',
    tagged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_job_id (job_id),
    INDEX idx_event_id (event_id),
    INDEX idx_campaign_type (campaign_type),
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### horizon_configuration
Stores Horizon-specific configuration overrides.

```sql
CREATE TABLE horizon_configuration (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) NOT NULL UNIQUE,
    config_value JSON NOT NULL,
    description TEXT,
    updated_by BIGINT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (config_key),
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

## Migration Order

1. Run Horizon installation migrations: `php artisan horizon:install`
2. Create horizon_alert_rules table
3. Create horizon_alert_history table
4. Create email_job_tags table
5. Create horizon_configuration table

## Default Configuration Data

Insert default alert rules for email campaigns:

```sql
INSERT INTO horizon_alert_rules (rule_name, rule_type, threshold_value, comparison_operator, time_window_minutes, alert_email) VALUES
('High Queue Backlog', 'queue_size', 100, '>', 5, 'admin@example.com'),
('Critical Queue Backlog', 'queue_size', 500, '>', 2, 'admin@example.com'),
('High Failure Rate', 'failure_rate', 10, '>', 10, 'admin@example.com'),
('Slow Email Processing', 'processing_time', 30, '>', 5, 'admin@example.com'),
('Email Campaign Failures', 'job_specific', 5, '>', 15, 'admin@example.com');

INSERT INTO horizon_configuration (config_key, config_value, description) VALUES
('max_processes', '10', 'Maximum number of queue worker processes'),
('balance_max_shift', '1', 'Maximum shift for auto-balancing'),
('balance_cooldown', '3', 'Cooldown period for auto-balancing'),
('memory_limit', '128', 'Memory limit in MB per worker'),
('trim_recent', '60', 'Minutes to keep recent job records'),
('trim_failed', '10080', 'Minutes to keep failed job records (7 days)'),
('trim_monitored', '10080', 'Minutes to keep monitored job records (7 days)');
```

## Redis Data Structure

Horizon uses the following Redis keys (for reference):

- `horizon:masters` - Active master supervisors
- `horizon:workload` - Current queue workload
- `horizon:failed_jobs` - Failed job records
- `horizon:recent_jobs` - Recently processed jobs
- `horizon:monitored_jobs` - Jobs being monitored
- `horizon:metrics:jobs:*` - Job processing metrics
- `horizon:metrics:queues:*` - Queue performance metrics

## Data Retention Strategy

- **horizon_alert_history**: Keep for 30 days
- **email_job_tags**: Keep for 7 days (matches Horizon's trim settings)
- **horizon_alert_rules**: No automatic cleanup (configuration data)
- **horizon_configuration**: No automatic cleanup (configuration data)
- **Redis data**: Managed by Horizon's trimming settings

## Performance Considerations

- Minimal database tables since Horizon handles most data in Redis
- Indexes on frequently queried columns
- Foreign key constraints for data integrity
- JSON columns for flexible configuration
- Redis memory optimization through Horizon's trimming settings