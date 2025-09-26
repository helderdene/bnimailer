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

## Architecture Overview

### Technology Stack
- **Framework**: Laravel 12.31.1 with PHP 8.2+
- **UI**: Livewire Volt + Flux components (reactive UI without Vue/React)
- **Authentication**: Laravel WorkOS integration for session validation
- **Database**: SQLite (default), configurable for MySQL/PostgreSQL
- **Queue**: Database driver for email job processing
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
1. Standard Laravel authentication routes in `routes/auth.php`
2. WorkOS middleware validates sessions for authenticated routes
3. Dashboard and settings require authentication + WorkOS validation

## Project-Specific Configuration

### Environment Variables
Key `.env` variables for the email system:
- `QUEUE_CONNECTION=database` - Required for email job processing
- `MAIL_*` - Email provider configuration
- WorkOS credentials for authentication

### Queue Worker Requirement
The email automation system requires a running queue worker. The `composer run dev` command automatically starts one, but for production:
```bash
php artisan queue:work --daemon
```

### Livewire/Flux Development
When creating new UI components:
1. Use Volt for single-file components: `php artisan make:volt ComponentName`
2. Leverage existing Flux components from `resources/views/flux/`
3. Follow the established pattern in `resources/views/livewire/settings/`