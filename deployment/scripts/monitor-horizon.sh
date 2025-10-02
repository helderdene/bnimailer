#!/bin/bash

#######################################
# Laravel Horizon Health Monitoring Script
# Purpose: Monitor Horizon health, queue sizes, and performance
# Created: 2025-09-28
#######################################

# Configuration
APP_DIR="${APP_DIR:-/var/www/email}"
REDIS_PASSWORD="${REDIS_PASSWORD:-YOUR_STRONG_REDIS_PASSWORD_HERE}"
REDIS_HOST="${REDIS_HOST:-127.0.0.1}"
REDIS_PORT="${REDIS_PORT:-6379}"
LOG_FILE="/var/log/horizon-monitor.log"
ALERT_EMAIL="${ALERT_EMAIL:-admin@yourdomain.com}"
HOSTNAME=$(hostname)

# Thresholds
MAX_QUEUE_SIZE=1000
MAX_FAILED_JOBS=100
MAX_WAIT_TIME=300  # 5 minutes in seconds
MIN_WORKERS=2
MAX_MEMORY_PERCENT=80

# Colors for terminal output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Alert tracking file (to prevent spam)
ALERT_STATE_FILE="/var/tmp/horizon-alert-state"

# Logging function
log() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

# Send alert function
send_alert() {
    local subject="$1"
    local message="$2"
    local alert_key="$3"

    # Check if we've already sent this alert recently (within 1 hour)
    if [ -f "$ALERT_STATE_FILE.$alert_key" ]; then
        local last_alert=$(stat -c %Y "$ALERT_STATE_FILE.$alert_key" 2>/dev/null || stat -f %m "$ALERT_STATE_FILE.$alert_key" 2>/dev/null)
        local current_time=$(date +%s)
        local diff=$((current_time - last_alert))

        if [ $diff -lt 3600 ]; then
            log "Alert suppressed (already sent within last hour): $subject"
            return
        fi
    fi

    # Send the alert
    log "ALERT: $subject"

    if command -v mail &> /dev/null; then
        echo "$message" | mail -s "[Horizon Alert] $subject on $HOSTNAME" "$ALERT_EMAIL"
    fi

    # Update alert state
    touch "$ALERT_STATE_FILE.$alert_key"
}

# Clear alert state
clear_alert() {
    local alert_key="$1"
    rm -f "$ALERT_STATE_FILE.$alert_key"
}

# Check if Horizon process is running
check_horizon_process() {
    log "Checking Horizon process..."

    if supervisorctl status horizon 2>/dev/null | grep -q "RUNNING"; then
        log "✓ Horizon process is running"
        clear_alert "horizon_down"
        return 0
    else
        send_alert "Horizon Process Down" \
            "Horizon is not running on $HOSTNAME. Attempting automatic restart..." \
            "horizon_down"

        # Attempt to restart
        log "Attempting to restart Horizon..."
        supervisorctl restart horizon

        sleep 5

        if supervisorctl status horizon 2>/dev/null | grep -q "RUNNING"; then
            log "✓ Horizon restarted successfully"
            send_alert "Horizon Restarted" \
                "Horizon was down but has been successfully restarted on $HOSTNAME" \
                "horizon_restarted"
        else
            log "✗ Failed to restart Horizon"
            return 1
        fi
    fi
}

# Check Redis connectivity
check_redis() {
    log "Checking Redis connectivity..."

    if redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ping 2>/dev/null | grep -q "PONG"; then
        log "✓ Redis is responding"
        clear_alert "redis_down"
        return 0
    else
        send_alert "Redis Connection Failed" \
            "Cannot connect to Redis on $HOSTNAME ($REDIS_HOST:$REDIS_PORT)" \
            "redis_down"
        return 1
    fi
}

# Check queue sizes
check_queue_sizes() {
    log "Checking queue sizes..."

    local queues=("default" "high" "low" "emails" "emails-high")
    local total_size=0
    local alert_triggered=false

    for queue in "${queues[@]}"; do
        local size=$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN "queues:$queue" 2>/dev/null || echo 0)
        total_size=$((total_size + size))

        if [ "$size" -gt "$MAX_QUEUE_SIZE" ]; then
            send_alert "Queue Size Alert: $queue" \
                "Queue '$queue' has $size jobs (threshold: $MAX_QUEUE_SIZE) on $HOSTNAME" \
                "queue_size_$queue"
            alert_triggered=true
        else
            clear_alert "queue_size_$queue"
        fi

        log "  Queue '$queue': $size jobs"
    done

    log "  Total queue size: $total_size jobs"

    if [ "$alert_triggered" = false ]; then
        log "✓ All queue sizes within limits"
    fi
}

# Check failed jobs
check_failed_jobs() {
    log "Checking failed jobs..."

    local failed_count=$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ZCARD "failed_jobs" 2>/dev/null || echo 0)

    log "  Failed jobs: $failed_count"

    if [ "$failed_count" -gt "$MAX_FAILED_JOBS" ]; then
        send_alert "Failed Jobs Alert" \
            "There are $failed_count failed jobs (threshold: $MAX_FAILED_JOBS) on $HOSTNAME" \
            "failed_jobs"
    else
        clear_alert "failed_jobs"
        log "✓ Failed jobs within limit"
    fi
}

# Check Horizon workers
check_horizon_workers() {
    log "Checking Horizon workers..."

    cd "$APP_DIR" || return 1

    # Get Horizon status via artisan
    local horizon_status=$(php artisan horizon:status 2>/dev/null)

    if echo "$horizon_status" | grep -q "Horizon is running"; then
        log "✓ Horizon is processing jobs"

        # Extract worker information
        local active_workers=$(ps aux | grep -c "[h]orizon:work" || echo 0)
        log "  Active workers: $active_workers"

        if [ "$active_workers" -lt "$MIN_WORKERS" ]; then
            send_alert "Low Worker Count" \
                "Only $active_workers workers running (minimum: $MIN_WORKERS) on $HOSTNAME" \
                "low_workers"
        else
            clear_alert "low_workers"
        fi
    else
        log "⚠ Horizon status unknown"
    fi
}

# Check memory usage
check_memory_usage() {
    log "Checking memory usage..."

    local horizon_pids=$(pgrep -f "horizon" | tr '\n' ' ')

    if [ -n "$horizon_pids" ]; then
        local total_memory=0

        for pid in $horizon_pids; do
            if [ -f "/proc/$pid/status" ]; then
                local mem_kb=$(grep VmRSS /proc/$pid/status | awk '{print $2}')
                total_memory=$((total_memory + mem_kb))
            fi
        done

        local total_memory_mb=$((total_memory / 1024))
        log "  Horizon memory usage: ${total_memory_mb}MB"

        # Get system memory
        local total_system_memory=$(grep MemTotal /proc/meminfo | awk '{print $2}')
        local memory_percent=$((total_memory * 100 / total_system_memory))

        if [ "$memory_percent" -gt "$MAX_MEMORY_PERCENT" ]; then
            send_alert "High Memory Usage" \
                "Horizon is using ${memory_percent}% of system memory (${total_memory_mb}MB) on $HOSTNAME" \
                "high_memory"
        else
            clear_alert "high_memory"
            log "✓ Memory usage within limits (${memory_percent}%)"
        fi
    fi
}

# Check job processing metrics
check_job_metrics() {
    log "Checking job processing metrics..."

    cd "$APP_DIR" || return 1

    # Get recent job metrics from Horizon
    local metrics=$(php artisan horizon:snapshot 2>/dev/null)

    if [ -n "$metrics" ]; then
        log "  Horizon metrics captured"

        # Check for long-running jobs
        local long_jobs=$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" \
            ZRANGEBYSCORE "horizon:measured_jobs" 0 +inf WITHSCORES 2>/dev/null | \
            awk 'NR%2==0 && $1>'"$MAX_WAIT_TIME" | wc -l)

        if [ "$long_jobs" -gt 0 ]; then
            send_alert "Slow Job Processing" \
                "Found $long_jobs jobs taking longer than ${MAX_WAIT_TIME} seconds on $HOSTNAME" \
                "slow_jobs"
        else
            clear_alert "slow_jobs"
            log "✓ Job processing times normal"
        fi
    fi
}

# Generate status report
generate_report() {
    log "Generating status report..."

    local report_file="/var/tmp/horizon-status-$(date +%Y%m%d_%H%M%S).txt"

    cat > "$report_file" <<EOF
Horizon Status Report
=====================
Generated: $(date)
Hostname: $HOSTNAME

Process Status:
--------------
$(supervisorctl status horizon 2>/dev/null || echo "Supervisor not available")

Queue Statistics:
----------------
Default: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:default 2>/dev/null || echo 0)
High: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:high 2>/dev/null || echo 0)
Low: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:low 2>/dev/null || echo 0)
Emails: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:emails 2>/dev/null || echo 0)
Failed: $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ZCARD failed_jobs 2>/dev/null || echo 0)

Active Workers:
--------------
$(ps aux | grep "[h]orizon:work" | wc -l) workers running

Memory Usage:
------------
$(ps aux | grep "[h]orizon" | awk '{sum+=$6} END {print "Total: " sum/1024 " MB"}')

Recent Logs:
-----------
$(tail -20 "$APP_DIR/storage/logs/horizon.log" 2>/dev/null | head -10)
EOF

    log "  Report saved to: $report_file"
}

# Health check endpoint for external monitoring
create_health_endpoint() {
    local health_file="/var/www/email/public/horizon-health.json"
    local status="healthy"
    local issues=()

    # Check various components
    if ! supervisorctl status horizon 2>/dev/null | grep -q "RUNNING"; then
        status="unhealthy"
        issues+=("Horizon process not running")
    fi

    if ! redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ping 2>/dev/null | grep -q "PONG"; then
        status="unhealthy"
        issues+=("Redis not responding")
    fi

    local queue_size=$(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" LLEN queues:default 2>/dev/null || echo 0)
    if [ "$queue_size" -gt "$MAX_QUEUE_SIZE" ]; then
        status="degraded"
        issues+=("Queue backlog detected")
    fi

    # Generate JSON health status
    cat > "$health_file" <<EOF
{
    "status": "$status",
    "timestamp": "$(date -Iseconds)",
    "checks": {
        "horizon": $(supervisorctl status horizon 2>/dev/null | grep -q "RUNNING" && echo "true" || echo "false"),
        "redis": $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ping 2>/dev/null | grep -q "PONG" && echo "true" || echo "false"),
        "queue_size": $queue_size,
        "failed_jobs": $(redis-cli -h "$REDIS_HOST" -p "$REDIS_PORT" -a "$REDIS_PASSWORD" ZCARD failed_jobs 2>/dev/null || echo 0)
    },
    "issues": [$(printf '"%s",' "${issues[@]}" | sed 's/,$//')],
    "hostname": "$HOSTNAME"
}
EOF

    log "  Health endpoint updated: $health_file"
}

# Main monitoring function
main() {
    log "=========================================="
    log "Starting Horizon health check..."
    log "=========================================="

    local exit_code=0

    # Run checks
    check_horizon_process || exit_code=1
    check_redis || exit_code=1
    check_queue_sizes
    check_failed_jobs
    check_horizon_workers
    check_memory_usage
    check_job_metrics
    generate_report
    create_health_endpoint

    log "=========================================="
    log "Health check completed (exit code: $exit_code)"
    log "=========================================="

    return $exit_code
}

# Run main function
main "$@"