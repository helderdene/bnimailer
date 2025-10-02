# Laravel Horizon Production Deployment Guide

## Overview

This guide covers the deployment and configuration of Laravel Horizon for production environments, including Redis setup, Supervisor configuration, and monitoring strategies.

## Prerequisites

- Ubuntu 20.04/22.04 or CentOS 7/8 server
- PHP 8.2+ with Redis extension
- Composer installed
- Laravel application deployed
- Root or sudo access for system configuration

## 1. Redis Installation and Configuration

### Install Redis Server

#### Ubuntu/Debian:
```bash
sudo apt update
sudo apt install redis-server
```

#### CentOS/RHEL:
```bash
sudo yum install epel-release
sudo yum install redis
```

### Configure Redis for Production

Edit `/etc/redis/redis.conf`:

```conf
# Bind to localhost for security (adjust if Redis is on different server)
bind 127.0.0.1 ::1

# Set a strong password
requirepass your_strong_redis_password_here

# Enable persistence
save 900 1
save 300 10
save 60 10000

# Set max memory and eviction policy
maxmemory 256mb
maxmemory-policy allkeys-lru

# Enable AOF persistence for better durability
appendonly yes
appendfsync everysec

# Disable dangerous commands
rename-command FLUSHDB ""
rename-command FLUSHALL ""
rename-command KEYS ""
rename-command CONFIG ""
```

### Start and Enable Redis

```bash
sudo systemctl start redis
sudo systemctl enable redis
sudo systemctl status redis
```

### Install PHP Redis Extension

```bash
sudo apt install php-redis  # Ubuntu/Debian
# OR
sudo yum install php-redis  # CentOS/RHEL

# Restart PHP-FPM
sudo systemctl restart php8.2-fpm
```

## 2. Laravel Horizon Installation

### Install Horizon Package

```bash
composer require laravel/horizon
php artisan horizon:install
```

### Configure Environment Variables

Update `.env` file:

```env
# Queue Configuration
QUEUE_CONNECTION=redis

# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=your_strong_redis_password_here
REDIS_PORT=6379
REDIS_CLIENT=phpredis

# Cache Configuration (optional but recommended)
CACHE_DRIVER=redis
SESSION_DRIVER=redis

# Horizon Configuration
HORIZON_PREFIX=yourapp_horizon
HORIZON_ADMIN_EMAILS=admin@yourdomain.com,team@yourdomain.com
```

### Configure Horizon for Production

Edit `config/horizon.php`:

```php
'environments' => [
    'production' => [
        'supervisor-1' => [
            'connection' => 'redis',
            'queue' => ['high', 'default'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 10,
            'minProcesses' => 2,
            'balanceMaxShift' => 1,
            'balanceCooldown' => 3,
            'memory' => 128,
            'tries' => 3,
            'timeout' => 90,
        ],
        'supervisor-2' => [
            'connection' => 'redis',
            'queue' => ['low', 'emails'],
            'balance' => 'simple',
            'maxProcesses' => 5,
            'minProcesses' => 1,
            'memory' => 128,
            'tries' => 3,
            'timeout' => 120,
        ],
    ],
],
```

## 3. Supervisor Configuration

### Install Supervisor

```bash
sudo apt install supervisor  # Ubuntu/Debian
# OR
sudo yum install supervisor  # CentOS/RHEL
```

### Create Horizon Supervisor Configuration

Create `/etc/supervisor/conf.d/horizon.conf`:

```ini
[program:horizon]
process_name=%(program_name)s
command=php /var/www/yourapp/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/yourapp/storage/logs/horizon.log
stopwaitsecs=3600
stdout_logfile_maxbytes=5MB
stdout_logfile_backups=10
```

### Start Supervisor

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start horizon
sudo supervisorctl status horizon
```

## 4. Nginx Configuration

Add Horizon route protection in your Nginx config:

```nginx
# Block public access to Horizon (handled by Laravel auth)
location /horizon {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 5. Monitoring and Health Checks

### Create Health Check Script

Create `/var/www/yourapp/scripts/check-horizon-health.sh`:

```bash
#!/bin/bash

# Check if Horizon is running
if supervisorctl status horizon | grep -q "RUNNING"; then
    echo "Horizon is running"
else
    echo "Horizon is not running! Attempting restart..."
    supervisorctl restart horizon

    # Send alert email
    echo "Horizon was down and has been restarted" | mail -s "Horizon Alert" admin@yourdomain.com
fi

# Check Redis connectivity
redis-cli -a your_strong_redis_password_here ping > /dev/null 2>&1
if [ $? -eq 0 ]; then
    echo "Redis is responsive"
else
    echo "Redis is not responding!"
    # Send alert
    echo "Redis is not responding on production server" | mail -s "Redis Alert" admin@yourdomain.com
fi

# Check queue size (alert if > 1000 jobs)
QUEUE_SIZE=$(redis-cli -a your_strong_redis_password_here llen queues:default 2>/dev/null)
if [ "$QUEUE_SIZE" -gt 1000 ]; then
    echo "Warning: Queue size is $QUEUE_SIZE"
    echo "Queue backlog detected: $QUEUE_SIZE jobs pending" | mail -s "Queue Alert" admin@yourdomain.com
fi
```

### Add to Crontab

```bash
# Add health check to run every 5 minutes
*/5 * * * * /var/www/yourapp/scripts/check-horizon-health.sh >> /var/www/yourapp/storage/logs/horizon-health.log 2>&1
```

## 6. Deployment Commands

### Initial Deployment

```bash
# Pull latest code
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
php artisan migrate --force

# Restart Horizon
php artisan horizon:terminate
supervisorctl restart horizon
```

### Zero-Downtime Deployment Script

Create `deploy.sh`:

```bash
#!/bin/bash

# Configuration
APP_DIR="/var/www/yourapp"
BACKUP_DIR="/var/backups/yourapp"
DATE=$(date +%Y%m%d_%H%M%S)

cd $APP_DIR

# Create backup
echo "Creating backup..."
tar -czf $BACKUP_DIR/backup_$DATE.tar.gz --exclude=node_modules --exclude=vendor .

# Pull latest code
echo "Pulling latest code..."
git pull origin main

# Install dependencies
echo "Installing dependencies..."
composer install --no-dev --optimize-autoloader

# Run migrations
echo "Running migrations..."
php artisan migrate --force

# Clear and cache
echo "Optimizing..."
php artisan optimize:clear
php artisan optimize

# Gracefully restart Horizon
echo "Restarting Horizon..."
php artisan horizon:pause
sleep 5
php artisan horizon:terminate
sleep 2
supervisorctl restart horizon
php artisan horizon:continue

echo "Deployment complete!"
```

## 7. Security Considerations

### Firewall Rules

```bash
# Allow Redis only from localhost
sudo ufw allow from 127.0.0.1 to any port 6379
sudo ufw deny 6379
```

### Redis Security Checklist

- ✅ Strong password configured
- ✅ Bind to localhost only
- ✅ Dangerous commands disabled
- ✅ Protected mode enabled
- ✅ Regular backups configured
- ✅ Monitoring alerts set up

### Horizon Dashboard Security

- ✅ Authentication required (WorkOS integration)
- ✅ Admin email whitelist configured
- ✅ HTTPS enforced in production
- ✅ Rate limiting enabled

## 8. Troubleshooting

### Common Issues and Solutions

#### Horizon Not Processing Jobs
```bash
# Check supervisor status
supervisorctl status horizon

# Check logs
tail -f /var/www/yourapp/storage/logs/horizon.log
tail -f /var/log/supervisor/supervisord.log

# Restart Horizon
php artisan horizon:terminate
supervisorctl restart horizon
```

#### Redis Connection Issues
```bash
# Test Redis connection
redis-cli -a your_password ping

# Check Redis logs
tail -f /var/log/redis/redis-server.log

# Verify PHP Redis extension
php -m | grep redis
```

#### High Memory Usage
```bash
# Check Horizon metrics
php artisan horizon:snapshot

# Adjust worker memory limits in config/horizon.php
# Reduce maxProcesses if needed
```

## 9. Performance Optimization

### Redis Optimization

```conf
# /etc/redis/redis.conf
tcp-backlog 511
tcp-keepalive 300
timeout 0

# Disable saving to disk if using AOF only
save ""

# Optimize for low latency
latency-monitor-threshold 100
```

### Horizon Optimization

```php
// config/horizon.php
'trim' => [
    'recent' => 60,      // Keep recent jobs for 1 hour
    'pending' => 60,     // Keep pending jobs for 1 hour
    'completed' => 60,   // Keep completed jobs for 1 hour
    'recent_failed' => 1440,  // Keep failed jobs for 1 day
    'failed' => 10080,   // Keep all failed jobs for 1 week
    'monitored' => 10080,
],
```

## 10. Monitoring Metrics

Key metrics to monitor:

1. **Queue Size**: Alert if > 1000 pending jobs
2. **Processing Time**: Alert if average > 30 seconds
3. **Failure Rate**: Alert if > 5% in 5 minutes
4. **Memory Usage**: Alert if worker uses > 90% allocated
5. **Redis Memory**: Alert if > 80% of max memory
6. **Worker Count**: Alert if < minimum workers running

## Maintenance

### Regular Tasks

- **Daily**: Check Horizon dashboard for failed jobs
- **Weekly**: Review queue performance metrics
- **Monthly**: Analyze and optimize slow jobs
- **Quarterly**: Review and adjust worker configuration

### Backup Strategy

```bash
# Daily Redis backup
0 2 * * * redis-cli -a your_password --rdb /var/backups/redis/dump_$(date +\%Y\%m\%d).rdb

# Keep last 30 days of backups
0 3 * * * find /var/backups/redis -name "dump_*.rdb" -mtime +30 -delete
```

## Support

For issues or questions:
1. Check Horizon dashboard at https://yourapp.com/horizon
2. Review logs in `/var/www/yourapp/storage/logs/`
3. Check Laravel documentation at https://laravel.com/docs/horizon
4. Contact system administrator

---

Last Updated: 2025-09-28
Version: 1.0.0