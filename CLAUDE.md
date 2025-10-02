# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview
Laravel 12 application with Livewire/Flux UI for an automated email service system. The system manages online meeting events (scheduled for Tuesdays) with automated email campaigns and manual attendance tracking.

## Essential Commands

### Development
```bash
# Start all development services (server, queue, logs, vite)
composer run dev

# Start individual services
php artisan serve           # Laravel development server
php artisan queue:listen    # Queue worker for email jobs
php artisan pail            # Real-time log viewer
npm run dev                 # Vite development server for assets

# Build assets for production
npm run build
```

### Testing & Quality
```bash
# Run tests
composer run test           # Run all tests
php artisan test           # Alternative test command
php artisan test --filter TestName  # Run specific test

# Code formatting
./vendor/bin/pint          # Laravel code formatter
```

### Database
```bash
# Migrations
php artisan migrate        # Run migrations
php artisan migrate:fresh  # Drop all tables and re-migrate
php artisan migrate:rollback  # Rollback last migration batch

# Database seeding
php artisan db:seed        # Run seeders
```

### Queue Management
```bash
php artisan queue:work     # Process queue jobs
php artisan queue:listen --tries=1  # Process with single retry
php artisan queue:table    # Create queue database table
php artisan queue:failed   # List failed queue jobs
php artisan queue:retry all # Retry failed jobs
```

### Laravel Horizon Commands (Queue Monitoring)
```bash
# Horizon process management
php artisan horizon        # Start Horizon (for local development)
php artisan horizon:pause  # Pause job processing
php artisan horizon:continue # Resume job processing
php artisan horizon:terminate # Gracefully terminate Horizon
php artisan horizon:status # Check Horizon status
php artisan horizon:clear  # Clear all Horizon data

# Monitoring and metrics
php artisan horizon:snapshot # Capture queue metrics snapshot
php artisan horizon:list    # List all Horizon supervisors

# Supervisor management (production)
supervisorctl start horizon   # Start Horizon via Supervisor
supervisorctl stop horizon    # Stop Horizon via Supervisor
supervisorctl restart horizon # Restart Horizon via Supervisor
supervisorctl status horizon  # Check Horizon supervisor status

# Custom alert commands
php artisan horizon:check-alerts # Check alert rules and send notifications
```

## Architecture Overview

### Technology Stack
- **Framework**: Laravel 12.31.1 with PHP 8.2+
- **UI**: Livewire Volt + Flux components (reactive UI without Vue/React)
- **Authentication**: Laravel Breeze with email/password authentication
- **Database**: SQLite (default), configurable for MySQL/PostgreSQL
- **Queue**: Redis driver with Laravel Horizon for monitoring
- **Queue Monitoring**: Laravel Horizon with custom alerting
- **Cache/Sessions**: Redis (optional, recommended for production)
- **Assets**: Vite with Tailwind CSS v4

### Key Architectural Patterns

#### Email Automation System
The system implements a scheduled email campaign for Tuesday events with:
1. Pre-event emails (5 days and 1 day before)
2. Post-event conditional emails based on attendance
3. Follow-up emails (1 day after)

Email jobs are queued when events are created and processed by background workers. Post-event emails await manual attendance updates before sending.

#### Livewire Component Structure
- **Volt Components**: Single-file Livewire components in `resources/views/livewire/`
- **Flux UI**: Pre-built components in `resources/views/flux/`
- **Reactive Properties**: Use `#[Livewire\Attributes\Validate]` for form validation
- **Real-time Updates**: Leverage Livewire's wire:model for two-way binding

### Database Schema Requirements
Based on the email system requirements in `docs/comprehensive_email_system_prompt.md`:
- `events` table: Event management with attendance tracking flags
- `clients` table: Registration and attendance status tracking
- `email_jobs` table: Scheduled email queue management
- `email_logs` table: Delivery tracking and analytics

### Authentication Flow
1. Standard Laravel Breeze authentication routes in `routes/auth.php`
2. Laravel's built-in auth middleware protects routes
3. Dashboard requires authentication + email verification
4. Password reset via email with time-limited tokens
5. "Remember me" functionality for persistent sessions

## Project-Specific Configuration

### Environment Variables
Key `.env` variables for the email system:
- `QUEUE_CONNECTION=redis` - Required for Horizon queue processing
- `REDIS_HOST=127.0.0.1` - Redis server location
- `REDIS_PASSWORD=null` - Redis password (set in production)
- `REDIS_PORT=6379` - Redis port
- `HORIZON_PREFIX=email_horizon` - Horizon Redis key prefix
- `HORIZON_ADMIN_EMAILS` - Comma-separated admin emails for Horizon access
- `MAIL_*` - Email provider configuration

### Queue Worker Requirement
The email automation system requires Laravel Horizon for queue processing.

**Development:**
```bash
php artisan horizon  # Starts Horizon locally
```

**Production:**
Horizon runs via Supervisor. Configuration is in `deployment/supervisor/horizon.conf`.
```bash
supervisorctl start horizon   # Start Horizon
supervisorctl status horizon  # Check status
```

For deployment and monitoring scripts, see:
- `deployment/deploy.sh` - Zero-downtime deployment script
- `deployment/scripts/monitor-horizon.sh` - Health monitoring
- `deployment/scripts/redis-backup.sh` - Redis backup script

### Livewire/Flux Development
When creating new UI components:
1. Use Volt for single-file components: `php artisan make:volt ComponentName`
2. Leverage existing Flux components from `resources/views/flux/`
3. Follow the established pattern in `resources/views/livewire/settings/`