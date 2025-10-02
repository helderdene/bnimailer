# Shared Hosting Deployment Guide

This application has been configured to work on both VPS/dedicated servers (with Redis/Horizon) and shared hosting environments (without Redis).

## Quick Start for Shared Hosting

### 1. Update .env file
Copy `.env.shared-hosting.example` to `.env` and update:
```bash
QUEUE_CONNECTION=database  # Use database instead of Redis
CACHE_DRIVER=database      # Use database for cache
SESSION_DRIVER=database    # Use database for sessions
```

### 2. Set up Cron Job
Add this single cron entry in your hosting control panel:
```bash
* * * * * cd /path/to/your/app && php artisan schedule:run >> /dev/null 2>&1
```

This will automatically handle:
- Queue processing every minute
- Health monitoring every 5 minutes
- Daily cleanup tasks
- Hourly queue restarts

### 3. Deploy Files
Use the deployment script:
```bash
chmod +x deployment/deploy-shared-hosting.sh
./deployment/deploy-shared-hosting.sh
```

Or manually upload files excluding:
- `.git/`
- `node_modules/`
- `vendor/` (install via composer on server)
- `.env` (create on server)

### 4. Run Initial Setup
```bash
# Create database tables
php artisan migrate

# Create queue tables
php artisan queue:table
php artisan queue:failed-table
php artisan cache:table
php artisan session:table
php artisan migrate

# Generate application key
php artisan key:generate

# Create storage link
php artisan storage:link
```

## Queue Monitoring

### Check Queue Status
```bash
# View current queue health
php artisan queue:monitor

# Get JSON output for automation
php artisan queue:monitor --json

# Send alert if thresholds exceeded
php artisan queue:monitor --alert
```

### Manual Queue Processing
If cron isn't working, manually process queues:
```bash
# Process up to 20 jobs
php artisan queue:work --stop-when-empty --max-jobs=20 --max-time=50

# Retry all failed jobs
php artisan queue:retry all

# Clear failed jobs older than 7 days
php artisan queue:prune-failed --hours=168
```

## File Structure

```
/home/username/
├── laravel_app/           # Application files (outside public)
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/          # Must be writable (755)
│   └── vendor/
└── public_html/           # Web accessible directory
    ├── index.php          # Entry point
    ├── .htaccess          # Apache configuration
    └── css/js/images/     # Public assets
```

## Troubleshooting

### Queue Jobs Not Processing
1. Verify cron job is running: Check `/var/log/cron`
2. Test manually: `php artisan queue:work --stop-when-empty`
3. Check logs: `tail -f storage/logs/laravel.log`

### Memory Issues
Reduce concurrent jobs in schedule:
```php
// routes/console.php
Schedule::command('queue:work --stop-when-empty --max-jobs=10 --max-time=30')
```

### Email Not Sending
1. Check SMTP settings in `.env`
2. Test email: `php artisan tinker` then `Mail::raw('Test', fn($m) => $m->to('test@example.com')->subject('Test'));`
3. Check failed jobs: `php artisan queue:failed`

## Monitoring Dashboard

Access queue statistics at: `https://yourdomain.com/admin/queue-status` (requires login)

## Performance Tips

1. **Process fewer jobs per minute**: Adjust `--max-jobs` in schedule
2. **Use job batching**: Group similar operations
3. **Enable OPcache**: Contact hosting support
4. **Optimize database**: Add indexes to `jobs` table
5. **Regular cleanup**: Remove old completed jobs

## Limitations vs VPS/Dedicated Hosting

| Feature | Shared Hosting | VPS/Dedicated |
|---------|---------------|---------------|
| Real-time processing | ❌ (1 min delay) | ✅ Instant |
| Queue monitoring | Basic | Full Horizon UI |
| Concurrent workers | Limited | Unlimited |
| Background jobs | Via cron only | Persistent workers |
| Redis caching | ❌ | ✅ |
| WebSockets | ❌ | ✅ |

## Support Resources

- **Documentation**: `/docs/shared-hosting-deployment.md`
- **Queue Monitor**: `php artisan queue:monitor`
- **Logs**: `/storage/logs/laravel.log`
- **Failed Jobs**: `php artisan queue:failed`

## When to Upgrade

Consider VPS hosting when:
- Queue delays exceed 5 minutes regularly
- Failed jobs exceed 100 daily
- Need real-time processing
- Require WebSocket support
- Need advanced monitoring

## Contact

For issues specific to shared hosting deployment, check:
1. Error logs in `/storage/logs/`
2. Queue status with `php artisan queue:monitor`
3. Hosting provider's PHP error logs
4. Contact your hosting support for server-specific issues