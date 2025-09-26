# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-27-attendance-tracking-enhancements/spec.md

## Endpoints

### GET /api/attendance/history

**Purpose:** Retrieve paginated attendance history records with filtering and sorting capabilities.

**Parameters:**
- `page` (integer, optional): Page number for pagination (default: 1)
- `per_page` (integer, optional): Records per page (default: 25, max: 100)
- `search` (string, optional): Search term for event name or participant
- `date_from` (date, optional): Start date for filtering (YYYY-MM-DD)
- `date_to` (date, optional): End date for filtering (YYYY-MM-DD)
- `sort_by` (string, optional): Column to sort by (event_date, event_name, attendance_rate)
- `sort_order` (string, optional): Sort direction (asc, desc)

**Response:**
```json
{
    "data": [
        {
            "event_id": 1,
            "event_name": "Weekly Tuesday Meeting",
            "event_date": "2025-09-24",
            "total_registered": 50,
            "total_present": 45,
            "total_absent": 5,
            "attendance_rate": 90.0,
            "recorded_at": "2025-09-24T15:30:00Z"
        }
    ],
    "meta": {
        "current_page": 1,
        "per_page": 25,
        "total": 150,
        "last_page": 6
    }
}
```

**Errors:**
- 400: Invalid date format or parameter values
- 401: Unauthorized access
- 422: Validation error for query parameters

### GET /api/attendance/analytics

**Purpose:** Retrieve attendance analytics metrics for dashboard visualization.

**Parameters:**
- `date_from` (date, required): Start date for analytics (YYYY-MM-DD)
- `date_to` (date, required): End date for analytics (YYYY-MM-DD)
- `metrics[]` (array, optional): Specific metrics to retrieve (attendance_trend, top_events, participation_rate)

**Response:**
```json
{
    "data": {
        "date_range": {
            "from": "2025-01-01",
            "to": "2025-09-27"
        },
        "metrics": {
            "average_attendance_rate": 87.5,
            "total_events": 38,
            "total_unique_participants": 250,
            "attendance_trend": [
                {"date": "2025-09", "rate": 89.2},
                {"date": "2025-08", "rate": 86.1}
            ],
            "top_attended_events": [
                {"name": "Q3 Planning", "rate": 95.0},
                {"name": "Product Launch", "rate": 93.5}
            ]
        }
    },
    "cached_at": "2025-09-27T10:00:00Z",
    "expires_at": "2025-09-27T11:00:00Z"
}
```

**Errors:**
- 400: Invalid date range (e.g., from > to)
- 401: Unauthorized access
- 422: Missing required parameters

### GET /api/attendance/participant/{email}/history

**Purpose:** Retrieve attendance history for a specific participant across all events.

**Parameters:**
- `email` (string, required): Participant's email address (URL parameter)
- `limit` (integer, optional): Maximum number of records (default: 50)

**Response:**
```json
{
    "data": {
        "participant": {
            "email": "john.doe@example.com",
            "name": "John Doe"
        },
        "attendance_history": [
            {
                "event_name": "Weekly Tuesday Meeting",
                "event_date": "2025-09-24",
                "status": "present",
                "registered_at": "2025-09-20T10:00:00Z"
            }
        ],
        "statistics": {
            "total_events": 20,
            "events_attended": 18,
            "attendance_rate": 90.0
        }
    }
}
```

**Errors:**
- 404: Participant not found
- 401: Unauthorized access

### POST /api/attendance/export

**Purpose:** Generate and download attendance reports in specified format.

**Parameters:**
- `format` (string, required): Export format (csv, pdf)
- `date_from` (date, optional): Start date for export
- `date_to` (date, optional): End date for export
- `event_ids[]` (array, optional): Specific event IDs to include
- `include_summary` (boolean, optional): Include summary statistics (default: true)

**Response:**
```json
{
    "data": {
        "job_id": "export_12345",
        "status": "processing",
        "format": "pdf",
        "estimated_time": 5,
        "download_url": null
    }
}
```

**Errors:**
- 400: Invalid format or date range
- 401: Unauthorized access
- 429: Rate limit exceeded (max 10 exports per minute)
- 422: Validation error

### GET /api/attendance/export/{job_id}/status

**Purpose:** Check the status of an export job and retrieve download URL when ready.

**Parameters:**
- `job_id` (string, required): Export job identifier (URL parameter)

**Response:**
```json
{
    "data": {
        "job_id": "export_12345",
        "status": "completed",
        "format": "pdf",
        "download_url": "/api/attendance/export/download/abc123def456",
        "expires_at": "2025-09-28T10:00:00Z",
        "file_size": 154320
    }
}
```

**Errors:**
- 404: Export job not found
- 401: Unauthorized access

### GET /api/attendance/export/download/{token}

**Purpose:** Download the generated export file.

**Parameters:**
- `token` (string, required): Secure download token (URL parameter)

**Response:** Binary file stream (CSV or PDF)

**Headers:**
- `Content-Type`: application/pdf or text/csv
- `Content-Disposition`: attachment; filename="attendance_report_2025-09-27.pdf"

**Errors:**
- 404: File not found or expired
- 401: Invalid or expired token

## Controllers

### AttendanceHistoryController
- Action: `index()` - Returns paginated attendance history
- Action: `show()` - Returns details for specific event attendance
- Business Logic: Query filtering, pagination, sorting
- Error Handling: Parameter validation, authorization checks

### AttendanceAnalyticsController
- Action: `metrics()` - Calculate and return analytics data
- Business Logic: Metric calculation, cache management, date range validation
- Error Handling: Cache failures fallback to real-time calculation

### AttendanceExportController
- Action: `create()` - Initialize export job
- Action: `status()` - Check export job status
- Action: `download()` - Stream file download
- Business Logic: Queue job creation, file generation, temporary storage
- Error Handling: Job failures, file cleanup, rate limiting

### ParticipantHistoryController
- Action: `show()` - Return participant's attendance history
- Business Logic: Email validation, history aggregation
- Error Handling: Participant not found scenarios

## Integration Points

### Authentication & Authorization
- All endpoints require authenticated user session via WorkOS
- Authorization policies check user permissions for attendance data access
- Export endpoints have additional rate limiting per user

### Queue Integration
- Export jobs are processed asynchronously using Laravel Queue
- Job status tracked in database with progress updates
- Failed jobs automatically retry with exponential backoff

### Cache Strategy
- Analytics endpoints use 1-hour cache TTL
- Cache keys include date range and user ID for isolation
- Cache warming via scheduled jobs for common date ranges

### File Storage
- Export files stored in `storage/app/exports/` with UUID filenames
- Automatic cleanup after 24 hours via scheduled job
- Download tokens expire after 1 hour for security