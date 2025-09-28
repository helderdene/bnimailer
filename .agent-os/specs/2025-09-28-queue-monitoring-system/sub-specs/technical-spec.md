# Technical Specification

This is the technical specification for the spec detailed in @.agent-os/specs/2025-09-28-queue-monitoring-system/spec.md

> Created: 2025-09-28
> Version: 2.0.0 (Horizon Integration)

## Technical Requirements

### Laravel Horizon Integration

- **Horizon Installation & Configuration**
  - Install Laravel Horizon package via Composer
  - Migrate from database queue driver to Redis
  - Configure Horizon supervisors for different queue priorities
  - Set up queue balancing strategies for email job distribution

- **Redis Configuration**
  - Install and configure Redis server for production
  - Set up Redis persistence for queue data reliability
  - Configure Redis memory limits and eviction policies
  - Implement Redis sentinel for high availability (future phase)

- **Custom Alert Service**
  - Build AlertNotificationService on top of Horizon metrics
  - Monitor Horizon's metrics for email-specific thresholds
  - Implement email notifications for critical queue events
  - Create custom Horizon metric recorders for email campaigns

### UI/UX Specifications

- **Horizon Dashboard Integration** (`/horizon`)
  - Secure Horizon dashboard with WorkOS authentication gate
  - Add navigation link in main sidebar
  - Customize Horizon's appearance to match application theme
  - Configure dashboard refresh rates and data retention

- **Main Dashboard Widget**
  - Queue health summary widget using Horizon's API
  - Display key metrics: jobs/minute, failed jobs, queue size
  - Color-coded status indicators (green/yellow/red)
  - Quick link to Horizon dashboard for details

### Integration Requirements

- **Email Job Enhancements**
  - Add Horizon tags to email jobs for filtering:
    - Event ID tags for tracking by event
    - Campaign type tags (pre-event, post-event, follow-up)
    - Priority tags for critical notifications
  - Implement job middleware for metrics collection
  - Add job retry strategies specific to email types

- **Supervisor Configuration**
  - Create Supervisor config for Horizon process
  - Implement auto-restart on failure
  - Configure process monitoring and alerting
  - Set up log rotation for Horizon logs

### Performance Criteria

- Redis connection pooling for optimal performance
- Horizon worker auto-scaling based on queue depth
- Maximum 50ms Redis operation latency
- Queue processing rate of 1000+ jobs/minute
- Failed job retry within 5 minutes

### Background Processing

- **Horizon Supervisors**
  - `default`: Standard email jobs (3 workers)
  - `high`: Critical notifications (5 workers)
  - `low`: Bulk operations (2 workers)

- **Custom Commands**
  - `horizon:check-health` - Custom health check command
  - `horizon:alert-check` - Check metrics and send alerts
  - `email:tag-cleanup` - Clean old Horizon tags

### Security Considerations

- Horizon dashboard behind authentication middleware
- WorkOS integration for access control
- Redis password authentication required
- Encrypted Redis connections in production
- Audit logging for Horizon configuration changes

## External Dependencies

- **laravel/horizon** - Queue monitoring and management
  - **Justification:** Industry-standard Laravel queue monitoring solution
  - **Version:** ^5.24 (Laravel 12 compatible)

- **predis/predis** - Redis client for PHP
  - **Justification:** Required by Horizon for Redis communication
  - **Version:** ^2.2

- **ext-redis** - PHP Redis extension (alternative to Predis)
  - **Justification:** Better performance than Predis for high-throughput
  - **Version:** PHP extension

## Migration Strategy

1. **Phase 1: Development Environment**
   - Install Redis locally
   - Configure Horizon with minimal workers
   - Test with existing email jobs

2. **Phase 2: Staging Deployment**
   - Deploy Redis to staging server
   - Migrate queue jobs gradually
   - Monitor performance and stability

3. **Phase 3: Production Rollout**
   - Deploy Redis with persistence enabled
   - Configure Supervisor for Horizon
   - Implement monitoring and alerting
   - Gradual migration from database to Redis queue

## Configuration Files

### horizon.php Configuration
```php
'environments' => [
    'production' => [
        'supervisor-1' => [
            'maxProcesses' => 10,
            'balanceMaxShift' => 1,
            'balanceCooldown' => 3,
        ],
    ],
    'local' => [
        'supervisor-1' => [
            'maxProcesses' => 3,
        ],
    ],
]
```

### Supervisor Configuration
```ini
[program:horizon]
process_name=%(program_name)s
command=php /path/to/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/path/to/horizon.log
stopwaitsecs=3600
```