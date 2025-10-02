# Shared Hosting Deployment Guide

## Overview

This guide covers deployment of the Laravel Email Application to shared hosting environments where Redis, Supervisor, and background processes are not available.

## Prerequisites

- Shared hosting with:
  - PHP 8.2+ support
  - MySQL/MariaDB database
  - Cron job access
  - SSH access (preferred) or FTP
  - Composer support (or ability to upload vendor folder)

## Queue Processing Strategy

Since shared hosting doesn't support persistent background processes, we'll use:
1. **Database queue driver** instead of Redis
2. **Cron-based queue processing** instead of Horizon
3. **Scheduled tasks** for monitoring

## 1. Environment Configuration

Update your `.env` file for shared hosting:

```env
# Application
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database (provided by hosting)
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password

# Queue Configuration (use database instead of Redis)
QUEUE_CONNECTION=database
# Disable Horizon since Redis is not available
HORIZON_ENABLED=false

# Cache & Sessions (use database)
CACHE_DRIVER=database
SESSION_DRIVER=database

# Mail configuration
MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_email@domain.com
MAIL_PASSWORD=your_email_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

## 2. Database Setup

### Create Queue Tables

Since we're using database queues, create the necessary tables:

```bash
# SSH into your hosting account
ssh username@yourhost.com

# Navigate to your application directory
cd public_html  # or wherever your app is located

# Run migrations
php artisan migrate

# Create queue tables if not already created
php artisan queue:table
php artisan queue:failed-table
php artisan cache:table
php artisan session:table
php artisan migrate
```

## 3. File Structure for Shared Hosting

Organize your files for shared hosting:

```
/home/username/
├── laravel_app/          # Application files (outside public)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   └── vendor/
├── public_html/          # Public directory (web root)
│   ├── index.php        # Modified to point to laravel_app
│   ├── .htaccess
│   └── [public assets]
```

### Modified public/index.php

Update `public_html/index.php` to point to the correct directories:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Maintenance mode check
if (file_exists($maintenance = __DIR__.'/../laravel_app/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader
require __DIR__.'/../laravel_app/vendor/autoload.php';

// Bootstrap Laravel
$app = require_once __DIR__.'/../laravel_app/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
```

## 4. Cron Job Configuration

Set up cron jobs for queue processing and scheduled tasks:

```bash
# Edit crontab (in cPanel or via SSH)
# Add these cron jobs:

# Laravel scheduler (runs every minute)
* * * * * cd /home/username/laravel_app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1

# Queue worker (runs every minute, processes up to 10 jobs)
* * * * * cd /home/username/laravel_app && /usr/local/bin/php artisan queue:work --stop-when-empty --max-jobs=10 --max-time=50 >> /dev/null 2>&1

# Backup cleanup (daily at 2 AM)
0 2 * * * cd /home/username/laravel_app && /usr/local/bin/php artisan backup:clean >> /dev/null 2>&1

# Queue restart (every 6 hours to prevent memory issues)
0 */6 * * * cd /home/username/laravel_app && /usr/local/bin/php artisan queue:restart >> /dev/null 2>&1
```

## 5. Queue Processing without Horizon

Create a custom command for queue monitoring without Horizon:

### Create app/Console/Commands/QueueMonitor.php

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QueueMonitor extends Command
{
    protected $signature = 'queue:monitor';
    protected $description = 'Monitor queue health and send alerts';

    public function handle()
    {
        // Check queue size
        $queueSize = DB::table('jobs')->count();
        $failedJobs = DB::table('failed_jobs')->count();

        // Alert if queue is backed up
        if ($queueSize > 1000) {
            Mail::raw("Queue backup alert: {$queueSize} jobs pending", function ($message) {
                $message->to(env('ADMIN_EMAIL'))
                       ->subject('Queue Backup Alert');
            });
        }

        // Alert if too many failed jobs
        if ($failedJobs > 100) {
            Mail::raw("Failed jobs alert: {$failedJobs} failed jobs", function ($message) {
                $message->to(env('ADMIN_EMAIL'))
                       ->subject('Failed Jobs Alert');
            });
        }

        $this->info("Queue size: {$queueSize}, Failed: {$failedJobs}");
    }
}
```

### Add to Kernel.php schedule

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // Process queues every minute
    $schedule->command('queue:work --stop-when-empty --max-jobs=10 --max-time=50')
             ->everyMinute()
             ->withoutOverlapping();

    // Monitor queue health every 5 minutes
    $schedule->command('queue:monitor')
             ->everyFiveMinutes();

    // Clean up old jobs daily
    $schedule->command('queue:prune-failed --hours=168')
             ->daily();

    // Check for Horizon alerts (modified to work without Redis)
    $schedule->command('horizon:check-alerts')
             ->everyFiveMinutes()
             ->when(function () {
                return env('HORIZON_ENABLED', false);
            });
}
```

## 6. Deployment Script for Shared Hosting

Create a simple deployment script `deploy-shared.sh`:

```bash
#!/bin/bash

# Configuration
APP_DIR="/home/username/laravel_app"
PUBLIC_DIR="/home/username/public_html"

echo "Starting deployment..."

# Put application in maintenance mode
php $APP_DIR/artisan down --message="Maintenance in progress" --retry=60

# Pull latest code (if using Git)
cd $APP_DIR
git pull origin main

# Install dependencies (if Composer is available)
if command -v composer &> /dev/null; then
    composer install --no-dev --optimize-autoloader
else
    echo "Composer not available, skipping dependency update"
fi

# Run migrations
php artisan migrate --force

# Clear and rebuild caches
php artisan cache:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Copy public assets
rsync -av --delete $APP_DIR/public/ $PUBLIC_DIR/ \
    --exclude=index.php \
    --exclude=.htaccess

# Set permissions
chmod -R 755 $APP_DIR/storage
chmod -R 755 $APP_DIR/bootstrap/cache

# Bring application back online
php $APP_DIR/artisan up

echo "Deployment complete!"
```

## 7. .htaccess Configuration

Create/update `public_html/.htaccess`:

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Force HTTPS
    RewriteCond %{HTTPS} !=on
    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]

    # Security Headers
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
</IfModule>

# PHP Configuration (if allowed)
<IfModule mod_php.c>
    php_value upload_max_filesize 10M
    php_value post_max_size 10M
    php_value max_execution_time 300
    php_value max_input_time 300
</IfModule>

# Deny access to sensitive files
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>

<Files "composer.json">
    Order allow,deny
    Deny from all
</Files>

<Files "package.json">
    Order allow,deny
    Deny from all
</Files>

<Files ".env">
    Order allow,deny
    Deny from all
</Files>
```

## 8. Monitoring without Horizon

Create a simple web-based queue status page:

### routes/web.php

```php
// Admin queue status (protect with auth)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/admin/queue-status', function () {
        $stats = [
            'pending_jobs' => DB::table('jobs')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'processed_today' => DB::table('jobs')
                ->whereDate('created_at', today())
                ->count(),
        ];

        return view('admin.queue-status', compact('stats'));
    });
});
```

### resources/views/admin/queue-status.blade.php

```blade
@extends('layouts.app')

@section('content')
<div class="container">
    <h2>Queue Status</h2>

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>Pending Jobs</h5>
                    <p class="display-4">{{ $stats['pending_jobs'] }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>Failed Jobs</h5>
                    <p class="display-4 text-danger">{{ $stats['failed_jobs'] }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5>Processed Today</h5>
                    <p class="display-4">{{ $stats['processed_today'] }}</p>
                </div>
            </div>
        </div>
    </div>

    @if($stats['failed_jobs'] > 0)
    <div class="mt-4">
        <form method="POST" action="{{ route('queue.retry-failed') }}">
            @csrf
            <button type="submit" class="btn btn-warning">Retry Failed Jobs</button>
        </form>
    </div>
    @endif
</div>
@endsection
```

## 9. Troubleshooting

### Common Issues

1. **Queue jobs not processing**
   - Check cron jobs are configured correctly
   - Verify PHP path in cron commands
   - Check error logs in `storage/logs/`

2. **Memory limit errors**
   - Reduce `--max-jobs` in queue:work command
   - Process fewer jobs per cron run
   - Contact hosting to increase memory limit

3. **Timeout errors**
   - Reduce `--max-time` in queue:work command
   - Split large jobs into smaller chunks
   - Use job batching for large operations

4. **Permission errors**
   - Ensure storage/ and bootstrap/cache/ are writable
   - Set correct ownership for uploaded files

### Monitoring Commands

```bash
# Check queue size
php artisan queue:monitor

# View failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Clear old failed jobs
php artisan queue:flush
```

## 10. Performance Optimization

1. **Database Optimization**
   - Add indexes to jobs table
   - Regularly clean old completed jobs
   - Use job batching for bulk operations

2. **Cron Optimization**
   - Process jobs in batches
   - Use `--stop-when-empty` to prevent long-running processes
   - Stagger cron jobs to avoid overlaps

3. **Application Optimization**
   - Enable OPcache if available
   - Minimize autoloaded files
   - Use database caching wisely

## Limitations

When using shared hosting, be aware of these limitations:

1. No real-time queue processing (depends on cron frequency)
2. Limited concurrent job processing
3. No advanced queue monitoring (Horizon features)
4. Potential memory and execution time limits
5. No supervisor for automatic restarts
6. Queue processing delays (up to 1 minute)

## Alternative: Managed Laravel Hosting

For better queue processing, consider:
- Laravel Forge
- Laravel Vapor (serverless)
- DigitalOcean App Platform
- Heroku
- Other VPS solutions

These provide full Redis/Horizon support and better queue processing capabilities.