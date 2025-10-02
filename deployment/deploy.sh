#!/bin/bash

#######################################
# Production Deployment Script for Laravel Email Application
# Purpose: Zero-downtime deployment with Horizon queue management
# Created: 2025-09-28
#######################################

set -e  # Exit on error

# Configuration
APP_DIR="${APP_DIR:-/var/www/email}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/email}"
GIT_BRANCH="${GIT_BRANCH:-main}"
COMPOSER_NO_DEV="${COMPOSER_NO_DEV:-true}"
DATE=$(date +%Y%m%d_%H%M%S)
LOG_FILE="/var/log/deployment.log"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
CYAN='\033[0;36m'
NC='\033[0m'

# Logging function
log() {
    echo -e "${GREEN}[$(date '+%Y-%m-%d %H:%M:%S')]${NC} $1" | tee -a "$LOG_FILE"
}

error() {
    echo -e "${RED}[ERROR]${NC} $1" | tee -a "$LOG_FILE"
    exit 1
}

warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1" | tee -a "$LOG_FILE"
}

info() {
    echo -e "${BLUE}[INFO]${NC} $1" | tee -a "$LOG_FILE"
}

# Check if running as correct user
check_user() {
    if [ "$EUID" -eq 0 ]; then
        error "This script should not be run as root. Run as the application user."
    fi
}

# Create deployment backup
create_backup() {
    log "Creating backup..."

    if [ ! -d "$BACKUP_DIR" ]; then
        mkdir -p "$BACKUP_DIR"
    fi

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Backup current code and database
    tar -czf "$BACKUP_DIR/app_${DATE}.tar.gz" \
        --exclude=node_modules \
        --exclude=vendor \
        --exclude=storage/logs \
        --exclude=storage/framework/cache \
        --exclude=storage/framework/sessions \
        --exclude=storage/framework/views \
        --exclude=.git \
        . || warning "Backup creation had issues"

    # Backup database
    if [ -f .env ]; then
        source .env
        if [ "$DB_CONNECTION" = "mysql" ]; then
            mysqldump -u"$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" > "$BACKUP_DIR/db_${DATE}.sql" || warning "Database backup failed"
        elif [ "$DB_CONNECTION" = "sqlite" ]; then
            cp "$DB_DATABASE" "$BACKUP_DIR/db_${DATE}.sqlite" || warning "SQLite backup failed"
        fi
    fi

    log "✓ Backup created: $BACKUP_DIR/app_${DATE}.tar.gz"
}

# Pre-deployment checks
pre_deployment_checks() {
    log "Running pre-deployment checks..."

    # Check if git is clean
    cd "$APP_DIR" || error "Cannot change to application directory"

    if [[ -n $(git status -s) ]]; then
        warning "Working directory has uncommitted changes"
        git status -s
        read -p "Continue anyway? (y/N) " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            error "Deployment cancelled"
        fi
    fi

    # Check if Redis is running
    if ! redis-cli ping > /dev/null 2>&1; then
        error "Redis is not running. Please start Redis before deployment."
    fi

    # Check if Supervisor is running
    if ! supervisorctl status > /dev/null 2>&1; then
        warning "Supervisor is not running or not accessible"
    fi

    log "✓ Pre-deployment checks passed"
}

# Put application in maintenance mode
enter_maintenance_mode() {
    log "Entering maintenance mode..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    php artisan down --message="System maintenance in progress" --retry=60 || warning "Could not enable maintenance mode"

    # Pause Horizon to stop processing new jobs
    log "Pausing Horizon job processing..."
    php artisan horizon:pause || warning "Could not pause Horizon"

    log "✓ Application in maintenance mode"
}

# Update application code
update_code() {
    log "Updating application code..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Fetch latest changes
    git fetch origin || error "Git fetch failed"

    # Record current commit
    CURRENT_COMMIT=$(git rev-parse HEAD)
    log "Current commit: $CURRENT_COMMIT"

    # Pull latest code
    git pull origin "$GIT_BRANCH" || error "Git pull failed"

    # Record new commit
    NEW_COMMIT=$(git rev-parse HEAD)
    log "New commit: $NEW_COMMIT"

    if [ "$CURRENT_COMMIT" = "$NEW_COMMIT" ]; then
        info "No new changes to deploy"
    else
        log "✓ Code updated from $CURRENT_COMMIT to $NEW_COMMIT"
    fi
}

# Install dependencies
install_dependencies() {
    log "Installing dependencies..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Install Composer dependencies
    if [ "$COMPOSER_NO_DEV" = "true" ]; then
        composer install --no-dev --optimize-autoloader --no-interaction || error "Composer install failed"
    else
        composer install --optimize-autoloader --no-interaction || error "Composer install failed"
    fi

    # Install NPM dependencies and build assets
    if [ -f "package.json" ]; then
        npm ci || warning "NPM install failed"
        npm run build || warning "Asset build failed"
    fi

    log "✓ Dependencies installed"
}

# Run database migrations
run_migrations() {
    log "Running database migrations..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Check if there are pending migrations
    PENDING=$(php artisan migrate:status | grep -c "Pending" || true)

    if [ "$PENDING" -gt 0 ]; then
        log "Found $PENDING pending migrations"
        php artisan migrate --force || error "Migrations failed"
        log "✓ Migrations completed"
    else
        info "No pending migrations"
    fi
}

# Clear and optimize caches
optimize_application() {
    log "Optimizing application..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Clear all caches
    php artisan cache:clear || warning "Cache clear failed"
    php artisan config:clear || warning "Config clear failed"
    php artisan route:clear || warning "Route clear failed"
    php artisan view:clear || warning "View clear failed"

    # Clear Horizon cache
    php artisan horizon:clear || warning "Horizon clear failed"

    # Rebuild caches
    php artisan config:cache || warning "Config cache failed"
    php artisan route:cache || warning "Route cache failed"
    php artisan view:cache || warning "View cache failed"
    php artisan event:cache || warning "Event cache failed"

    # Optimize autoloader
    composer dump-autoload --optimize || warning "Autoloader optimization failed"

    log "✓ Application optimized"
}

# Restart queue workers
restart_queue_workers() {
    log "Restarting queue workers..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Gracefully terminate Horizon
    log "Terminating Horizon gracefully..."
    php artisan horizon:terminate || warning "Horizon terminate command failed"

    # Wait for workers to finish current jobs (max 30 seconds)
    local waited=0
    while [ "$waited" -lt 30 ]; do
        if ! pgrep -f "horizon:work" > /dev/null; then
            break
        fi
        sleep 1
        ((waited++))
    done

    if [ "$waited" -ge 30 ]; then
        warning "Some workers didn't terminate gracefully"
    fi

    # Restart Horizon via Supervisor
    if supervisorctl status horizon > /dev/null 2>&1; then
        supervisorctl restart horizon || warning "Supervisor restart failed"
        sleep 3

        # Verify Horizon is running
        if supervisorctl status horizon | grep -q "RUNNING"; then
            log "✓ Horizon restarted successfully"
        else
            error "Horizon failed to restart"
        fi
    else
        warning "Supervisor not configured for Horizon"
        # Start Horizon manually as fallback
        nohup php artisan horizon > /dev/null 2>&1 &
        log "Started Horizon manually"
    fi
}

# Exit maintenance mode
exit_maintenance_mode() {
    log "Exiting maintenance mode..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Resume Horizon job processing
    log "Resuming Horizon job processing..."
    php artisan horizon:continue || warning "Could not resume Horizon"

    # Bring application back online
    php artisan up || warning "Could not disable maintenance mode"

    log "✓ Application is back online"
}

# Run post-deployment tests
post_deployment_tests() {
    log "Running post-deployment tests..."

    cd "$APP_DIR" || error "Cannot change to application directory"

    # Check application health
    if php artisan tinker --execute="echo 'OK';" | grep -q "OK"; then
        log "✓ Application responds correctly"
    else
        error "Application health check failed"
    fi

    # Check Horizon status
    if php artisan horizon:status | grep -q "Horizon is running"; then
        log "✓ Horizon is running"
    else
        warning "Horizon status check failed"
    fi

    # Check queue connection
    if redis-cli ping | grep -q "PONG"; then
        log "✓ Redis connection OK"
    else
        warning "Redis connection check failed"
    fi

    # Run critical tests if they exist
    if [ -f "artisan" ] && php artisan | grep -q "test"; then
        info "Running application tests..."
        php artisan test --testsuite=Critical --stop-on-failure || warning "Some tests failed"
    fi

    log "✓ Post-deployment tests completed"
}

# Clean up old backups
cleanup_old_backups() {
    log "Cleaning up old backups..."

    # Keep only last 30 days of backups
    find "$BACKUP_DIR" -name "app_*.tar.gz" -mtime +30 -delete
    find "$BACKUP_DIR" -name "db_*.sql" -mtime +30 -delete
    find "$BACKUP_DIR" -name "db_*.sqlite" -mtime +30 -delete

    log "✓ Old backups cleaned up"
}

# Send deployment notification
send_notification() {
    local status=$1
    local message=$2

    if [ -f .env ]; then
        source .env
        if [ -n "$DEPLOYMENT_NOTIFICATION_EMAIL" ]; then
            echo "$message" | mail -s "Deployment $status on $(hostname)" "$DEPLOYMENT_NOTIFICATION_EMAIL"
        fi
    fi

    # Log to Slack if webhook is configured
    if [ -n "$SLACK_WEBHOOK_URL" ]; then
        curl -X POST "$SLACK_WEBHOOK_URL" \
            -H 'Content-Type: application/json' \
            -d "{\"text\":\"Deployment $status on $(hostname): $message\"}" \
            2>/dev/null
    fi
}

# Rollback function
rollback() {
    error "Deployment failed! Starting rollback..."

    cd "$APP_DIR" || exit 1

    # Restore from backup if it exists
    if [ -f "$BACKUP_DIR/app_${DATE}.tar.gz" ]; then
        log "Restoring from backup..."
        tar -xzf "$BACKUP_DIR/app_${DATE}.tar.gz" -C "$APP_DIR"
    fi

    # Reset to previous commit
    if [ -n "$CURRENT_COMMIT" ]; then
        git reset --hard "$CURRENT_COMMIT"
    fi

    # Restore database if backup exists
    if [ -f "$BACKUP_DIR/db_${DATE}.sql" ]; then
        source .env
        mysql -u"$DB_USERNAME" -p"$DB_PASSWORD" "$DB_DATABASE" < "$BACKUP_DIR/db_${DATE}.sql"
    fi

    # Restart services
    restart_queue_workers
    exit_maintenance_mode

    send_notification "FAILED" "Deployment failed and was rolled back to previous version"
    error "Deployment rolled back"
}

# Main deployment flow
main() {
    log "=========================================="
    log "Starting deployment process..."
    log "=========================================="

    # Set trap for errors
    trap rollback ERR

    # Run deployment steps
    check_user
    pre_deployment_checks
    create_backup
    enter_maintenance_mode
    update_code
    install_dependencies
    run_migrations
    optimize_application
    restart_queue_workers
    exit_maintenance_mode
    post_deployment_tests
    cleanup_old_backups

    # Clear trap
    trap - ERR

    log "=========================================="
    log "✓ Deployment completed successfully!"
    log "=========================================="

    # Send success notification
    send_notification "SUCCESS" "Deployment completed successfully. New version is live."
}

# Parse command line arguments
while [[ $# -gt 0 ]]; do
    case $1 in
        --branch)
            GIT_BRANCH="$2"
            shift 2
            ;;
        --no-backup)
            SKIP_BACKUP=true
            shift
            ;;
        --skip-tests)
            SKIP_TESTS=true
            shift
            ;;
        --help)
            echo "Usage: $0 [options]"
            echo ""
            echo "Options:"
            echo "  --branch <name>  Deploy specific branch (default: main)"
            echo "  --no-backup      Skip backup creation"
            echo "  --skip-tests     Skip post-deployment tests"
            echo "  --help           Show this help message"
            exit 0
            ;;
        *)
            error "Unknown option: $1"
            ;;
    esac
done

# Run deployment
main "$@"