#!/bin/bash

#######################################
# Redis Backup Script for Laravel Email Application
# Purpose: Automated Redis backup with retention policy
# Created: 2025-09-28
#######################################

# Configuration
REDIS_PASSWORD="${REDIS_PASSWORD:-YOUR_STRONG_REDIS_PASSWORD_HERE}"
REDIS_HOST="${REDIS_HOST:-127.0.0.1}"
REDIS_PORT="${REDIS_PORT:-6379}"
BACKUP_DIR="/var/backups/redis"
RETENTION_DAYS=30
DATE=$(date +%Y%m%d_%H%M%S)
LOG_FILE="/var/log/redis-backup.log"

# Email notification settings
ALERT_EMAIL="admin@yourdomain.com"
HOSTNAME=$(hostname)

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Logging function
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

# Error handling
handle_error() {
    log "ERROR: $1"
    echo -e "${RED}ERROR: $1${NC}"

    # Send email alert
    if command -v mail &> /dev/null; then
        echo "Redis backup failed on $HOSTNAME: $1" | mail -s "Redis Backup Failure" "$ALERT_EMAIL"
    fi

    exit 1
}

# Success notification
send_success_notification() {
    local backup_size=$1
    local duration=$2

    if command -v mail &> /dev/null; then
        cat <<EOF | mail -s "Redis Backup Success on $HOSTNAME" "$ALERT_EMAIL"
Redis backup completed successfully on $HOSTNAME

Details:
- Backup file: $BACKUP_FILE
- Size: $backup_size
- Duration: $duration seconds
- Retention: $RETENTION_DAYS days

Current backup count: $(ls -1 "$BACKUP_DIR"/dump_*.rdb 2>/dev/null | wc -l)
EOF
    fi
}

# Check prerequisites
check_prerequisites() {
    # Check if backup directory exists
    if [ ! -d "$BACKUP_DIR" ]; then
        log "Creating backup directory: $BACKUP_DIR"
        mkdir -p "$BACKUP_DIR" || handle_error "Failed to create backup directory"
    fi

    # Check Redis CLI availability
    if ! command -v redis-cli &> /dev/null; then
        handle_error "redis-cli is not installed"
    fi

    # Test Redis connection
    if ! redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ping &> /dev/null; then
        handle_error "Cannot connect to Redis server"
    fi
}

# Perform backup
perform_backup() {
    local start_time=$(date +%s)

    BACKUP_FILE="$BACKUP_DIR/dump_${DATE}.rdb"

    log "Starting Redis backup to $BACKUP_FILE"

    # Trigger BGSAVE
    redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" BGSAVE &> /dev/null || handle_error "Failed to initiate BGSAVE"

    # Wait for background save to complete
    log "Waiting for background save to complete..."
    while [ "$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LASTSAVE 2>/dev/null)" == "$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LASTSAVE 2>/dev/null)" ]; do
        sleep 1
    done

    # Copy the dump file
    REDIS_DIR=$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" CONFIG GET dir 2>/dev/null | tail -1)
    SOURCE_FILE="$REDIS_DIR/dump.rdb"

    if [ -f "$SOURCE_FILE" ]; then
        cp "$SOURCE_FILE" "$BACKUP_FILE" || handle_error "Failed to copy dump file"

        # Compress the backup
        log "Compressing backup file..."
        gzip -9 "$BACKUP_FILE" || handle_error "Failed to compress backup"
        BACKUP_FILE="${BACKUP_FILE}.gz"

        # Set proper permissions
        chmod 600 "$BACKUP_FILE"

        # Calculate backup size
        local backup_size=$(du -h "$BACKUP_FILE" | cut -f1)
        local end_time=$(date +%s)
        local duration=$((end_time - start_time))

        log "Backup completed successfully: $BACKUP_FILE (Size: $backup_size, Duration: ${duration}s)"

        return 0
    else
        handle_error "Redis dump file not found at $SOURCE_FILE"
    fi
}

# Clean old backups
cleanup_old_backups() {
    log "Cleaning up backups older than $RETENTION_DAYS days..."

    local deleted_count=0
    while IFS= read -r file; do
        log "Deleting old backup: $(basename "$file")"
        rm -f "$file"
        ((deleted_count++))
    done < <(find "$BACKUP_DIR" -name "dump_*.rdb.gz" -mtime +$RETENTION_DAYS -type f)

    if [ $deleted_count -gt 0 ]; then
        log "Deleted $deleted_count old backup(s)"
    else
        log "No old backups to delete"
    fi
}

# Verify backup integrity
verify_backup() {
    log "Verifying backup integrity..."

    # Test if the gzip file is valid
    if gzip -t "$BACKUP_FILE" 2>/dev/null; then
        log "Backup verification successful"
        return 0
    else
        handle_error "Backup verification failed - corrupt backup file"
    fi
}

# Generate backup report
generate_report() {
    log "Generating backup report..."

    local report_file="$BACKUP_DIR/backup_report_${DATE}.txt"

    cat > "$report_file" <<EOF
Redis Backup Report
===================
Date: $(date)
Hostname: $HOSTNAME

Current Backups:
----------------
$(ls -lh "$BACKUP_DIR"/dump_*.rdb.gz 2>/dev/null | tail -10)

Disk Usage:
-----------
Backup Directory: $(du -sh "$BACKUP_DIR" 2>/dev/null | cut -f1)
Available Space: $(df -h "$BACKUP_DIR" | awk 'NR==2 {print $4}')

Redis Info:
-----------
$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" INFO server 2>/dev/null | grep -E "redis_version|uptime_in_days")
$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" INFO memory 2>/dev/null | grep -E "used_memory_human|used_memory_peak_human")
$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" INFO persistence 2>/dev/null | grep -E "rdb_last_save_time|aof_enabled")

Queue Statistics:
-----------------
Default Queue: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:default 2>/dev/null || echo "0")
High Queue: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:high 2>/dev/null || echo "0")
Low Queue: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:low 2>/dev/null || echo "0")
Failed Jobs: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ZCARD failed_jobs 2>/dev/null || echo "0")
EOF

    log "Report saved to $report_file"
}

# Main execution
main() {
    log "=== Starting Redis Backup Process ==="

    # Lock file to prevent concurrent backups
    LOCK_FILE="/var/run/redis-backup.lock"
    exec 200>"$LOCK_FILE"

    if ! flock -n 200; then
        log "Another backup process is already running"
        exit 0
    fi

    # Run backup steps
    check_prerequisites
    perform_backup
    verify_backup
    cleanup_old_backups
    generate_report

    # Calculate and send success notification
    local backup_size=$(du -h "$BACKUP_FILE" | cut -f1)
    local duration=$SECONDS
    send_success_notification "$backup_size" "$duration"

    log "=== Redis Backup Process Completed Successfully ==="

    # Release lock
    flock -u 200
}

# Trap errors
trap 'handle_error "Script interrupted"' INT TERM

# Run main function
main "$@"