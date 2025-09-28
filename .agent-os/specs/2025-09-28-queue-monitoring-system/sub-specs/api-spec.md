# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-28-queue-monitoring-system/spec.md

> Created: 2025-09-28
> Version: 2.0.0 (Horizon Integration)

## Overview

This API specification defines custom endpoints that complement Laravel Horizon's built-in monitoring capabilities, focusing on email campaign-specific monitoring, alerting, and configuration management.

## Horizon Native Endpoints

Laravel Horizon provides these built-in endpoints (accessible at `/horizon`):
- Dashboard UI with real-time metrics
- Supervisor status and control
- Job metrics and failed job management
- Queue workload visualization

## Custom API Endpoints

### Alert Management

#### GET /api/horizon-alerts/rules

**Purpose:** Retrieve configured alert rules for email campaign monitoring
**Parameters:**
- `enabled` (optional): Filter by enabled status (true|false)
- `rule_type` (optional): queue_size|failure_rate|processing_time|job_specific
**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "rule_name": "High Queue Backlog",
      "rule_type": "queue_size",
      "threshold_value": 100,
      "comparison_operator": ">",
      "time_window_minutes": 5,
      "enabled": true,
      "alert_email": "admin@example.com"
    }
  ]
}
```
**Errors:** 401 Unauthorized

#### POST /api/horizon-alerts/rules

**Purpose:** Create a new alert rule
**Request Body:**
```json
{
  "rule_name": "Critical Email Delays",
  "rule_type": "processing_time",
  "job_class": "App\\Jobs\\SendEventEmail",
  "threshold_value": 60,
  "comparison_operator": ">",
  "time_window_minutes": 10,
  "alert_email": "admin@example.com"
}
```
**Response:**
```json
{
  "message": "Alert rule created successfully",
  "rule_id": 6
}
```
**Errors:** 401 Unauthorized, 403 Forbidden, 422 Validation Error

#### PUT /api/horizon-alerts/rules/{rule_id}

**Purpose:** Update an existing alert rule
**Parameters:**
- `rule_id` (required): ID of the rule to update
**Request Body:** Same as POST (partial updates allowed)
**Response:**
```json
{
  "message": "Alert rule updated successfully"
}
```
**Errors:** 401 Unauthorized, 403 Forbidden, 404 Not Found

#### DELETE /api/horizon-alerts/rules/{rule_id}

**Purpose:** Delete an alert rule
**Parameters:**
- `rule_id` (required): ID of the rule to delete
**Response:**
```json
{
  "message": "Alert rule deleted successfully"
}
```
**Errors:** 401 Unauthorized, 403 Forbidden, 404 Not Found

#### GET /api/horizon-alerts/history

**Purpose:** Retrieve alert trigger history
**Parameters:**
- `rule_id` (optional): Filter by specific rule
- `resolved` (optional): Filter by resolution status
- `from` (optional): Start date (ISO 8601)
- `to` (optional): End date (ISO 8601)
- `limit` (optional): Number of records (default: 50)
**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "alert_rule": {
        "id": 1,
        "rule_name": "High Queue Backlog"
      },
      "triggered_at": "2025-09-28T10:00:00Z",
      "resolved_at": "2025-09-28T10:15:00Z",
      "alert_details": {
        "queue_size": 150,
        "threshold": 100
      },
      "notification_sent": true
    }
  ]
}
```
**Errors:** 401 Unauthorized

### Email Job Monitoring

#### GET /api/horizon-email/stats

**Purpose:** Get email-specific queue statistics from Horizon metrics
**Parameters:**
- `event_id` (optional): Filter by specific event
- `campaign_type` (optional): pre-event-5d|pre-event-1d|post-event|follow-up
- `period` (optional): hour|day|week (default: day)
**Response:**
```json
{
  "total_sent": 2500,
  "pending": 150,
  "failed": 5,
  "average_processing_time": 2.5,
  "by_campaign_type": {
    "pre-event-5d": 800,
    "pre-event-1d": 900,
    "post-event": 600,
    "follow-up": 200
  },
  "by_status": {
    "queued": 150,
    "processing": 10,
    "completed": 2340,
    "failed": 5
  }
}
```
**Errors:** 401 Unauthorized

#### POST /api/horizon-email/tag-job

**Purpose:** Tag an email job for Horizon monitoring
**Request Body:**
```json
{
  "job_id": "horizon-job-1234",
  "event_id": 45,
  "campaign_type": "pre-event-5d",
  "priority": "high"
}
```
**Response:**
```json
{
  "message": "Job tagged successfully",
  "horizon_tags": ["event:45", "campaign:pre-event-5d", "priority:high"]
}
```
**Errors:** 401 Unauthorized, 422 Validation Error

### Horizon Configuration

#### GET /api/horizon-config

**Purpose:** Retrieve Horizon configuration overrides
**Response:**
```json
{
  "max_processes": 10,
  "balance_max_shift": 1,
  "balance_cooldown": 3,
  "memory_limit": 128,
  "trim_recent": 60,
  "trim_failed": 10080,
  "trim_monitored": 10080
}
```
**Errors:** 401 Unauthorized, 403 Forbidden

#### PUT /api/horizon-config

**Purpose:** Update Horizon configuration overrides
**Request Body:**
```json
{
  "max_processes": 15,
  "memory_limit": 256
}
```
**Response:**
```json
{
  "message": "Configuration updated successfully",
  "restart_required": true
}
```
**Errors:** 401 Unauthorized, 403 Forbidden, 422 Validation Error

### Health Check

#### GET /api/horizon-health

**Purpose:** Custom health check combining Horizon status with email-specific metrics
**Response:**
```json
{
  "horizon_status": "running",
  "redis_connected": true,
  "supervisors": {
    "total": 3,
    "running": 3
  },
  "email_queue": {
    "healthy": true,
    "pending_critical": 0,
    "oldest_job_minutes": 2
  },
  "alerts": {
    "active": 0,
    "last_triggered": null
  },
  "last_check": "2025-09-28T10:05:00Z"
}
```
**Errors:** 503 Service Unavailable (if Horizon is down)

## Authentication

All custom API endpoints require:
- Laravel Sanctum authentication or session authentication
- WorkOS session validation for admin operations
- Admin role required for configuration changes

## Rate Limiting

- Alert rule modifications: 10 requests per minute
- Configuration updates: 5 requests per minute
- Statistics endpoints: 60 requests per minute
- Health check: No rate limit

## Integration with Horizon

These custom endpoints work alongside Horizon's native features:
- Read metrics from Horizon's Redis storage
- Use Horizon tags for job filtering
- Trigger Horizon commands via API when needed
- Complement Horizon UI with email-specific views