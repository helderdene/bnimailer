# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-29-attendance-report-excel/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## Endpoints

### GET /events/{event}/attendance-report/export

**Purpose:** Generate and download an Excel attendance report for a specific event

**Parameters:**
- Path: `event` (integer) - The event ID
- Query: `format` (optional, string) - Export format, defaults to 'xlsx'

**Response:**
- Success (200): Binary Excel file download with appropriate headers
- Unauthorized (403): JSON error if user doesn't own the event
- Not Found (404): JSON error if event doesn't exist

**Headers:**
- Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
- Content-Disposition: attachment; filename="event-{id}-attendance-report-{timestamp}.xlsx"

**Errors:**
- 403: {"error": "You do not have permission to export this event's report"}
- 404: {"error": "Event not found"}
- 500: {"error": "Failed to generate report. Please try again later"}

### GET /api/events/{event}/attendance-report/status

**Purpose:** Check the generation status for async report processing (for large events)

**Parameters:**
- Path: `event` (integer) - The event ID
- Query: `job_id` (string) - The queued job ID

**Response:**
- Success (200): {"status": "pending|processing|completed|failed", "download_url": "..."}
- Unauthorized (403): JSON error if user doesn't own the event

**Errors:**
- 403: {"error": "Unauthorized access"}
- 404: {"error": "Job not found"}

## Controllers

### EventAttendanceReportController

**Actions:**
- `export()` - Main method to generate and return Excel file
- `checkStatus()` - Check async job status for large reports

**Business Logic:**
1. Verify user authorization via EventPolicy
2. Load event with related data (clients, emailLogs)
3. Determine sync vs async processing based on participant count
4. For sync: Generate and return Excel file immediately
5. For async: Queue job and return job ID for status checking

**Error Handling:**
- Authorization failures return 403 with clear message
- Missing resources return 404
- Generation failures are logged and return 500 with generic message
- Formula injection prevention in all text fields

## Route Registration

```php
// In routes/web.php
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/events/{event}/attendance-report/export',
        [EventAttendanceReportController::class, 'export'])
        ->name('events.attendance-report.export');
});

// In routes/api.php
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/api/events/{event}/attendance-report/status',
        [EventAttendanceReportController::class, 'checkStatus'])
        ->name('api.events.attendance-report.status');
});
```

## Integration Points

- **EventPolicy:** Must add `exportReport` method to verify ownership
- **Event Model:** Add relationship methods for efficient data loading
- **Livewire Components:** Update event detail views to include export button
- **Queue System:** Configure dedicated queue for report generation jobs