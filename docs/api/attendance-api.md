# Attendance API Documentation

## Overview

The Attendance API provides endpoints for managing and analyzing event attendance data. All endpoints require authentication and implement rate limiting to ensure system stability.

## Authentication

All API endpoints require authentication using Laravel's standard authentication middleware. Include the authentication token in your request headers:

```
Authorization: Bearer YOUR_API_TOKEN
```

## Rate Limiting

- Standard endpoints: 60 requests per minute
- Export endpoints: 10 requests per minute

When rate limited, the API returns a 429 status code with a `Retry-After` header indicating when you can retry.

## Base URL

```
https://your-domain.com/api/attendance
```

## Endpoints

### 1. Get Attendance History

Retrieve paginated attendance history for all events.

**Endpoint:** `GET /history`

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| start_date | date | No | Filter events from this date (YYYY-MM-DD) |
| end_date | date | No | Filter events until this date (YYYY-MM-DD) |
| search | string | No | Search by event name |
| per_page | integer | No | Results per page (1-100, default: 20) |
| sort_by | string | No | Sort by: event_date, event_name, attendance_rate |
| sort_direction | string | No | Sort direction: asc, desc (default: desc) |

**Response:**
```json
{
  "data": [
    {
      "event_id": 1,
      "event_name": "Weekly Meeting",
      "event_date": "2025-09-20",
      "total_participants": 50,
      "attended_count": 45,
      "did_not_attend_count": 5,
      "attendance_rate": 90.0
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 20,
    "total": 100,
    "from": 1,
    "to": 20
  },
  "links": {
    "first": "http://domain.com/api/attendance/history?page=1",
    "last": "http://domain.com/api/attendance/history?page=5",
    "prev": null,
    "next": "http://domain.com/api/attendance/history?page=2"
  }
}
```

### 2. Get Attendance Analytics

Retrieve comprehensive analytics for attendance data.

**Endpoint:** `GET /analytics`

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| start_date | date | No | Analytics from this date (default: 6 months ago) |
| end_date | date | No | Analytics until this date (default: today) |

**Response:**
```json
{
  "overall_metrics": {
    "total_events": 25,
    "total_participants": 750,
    "total_attended": 650,
    "average_attendance_rate": 86.7
  },
  "monthly_trends": [
    {
      "month": "2025-09",
      "total_events": 4,
      "average_attendance_rate": 88.5
    }
  ],
  "top_events": [
    {
      "event_name": "Annual Conference",
      "event_date": "2025-09-15",
      "attendance_rate": 95.0
    }
  ],
  "lowest_events": [
    {
      "event_name": "Optional Workshop",
      "event_date": "2025-09-10",
      "attendance_rate": 65.0
    }
  ]
}
```

### 3. Get Event Participants

Retrieve participants for a specific event.

**Endpoint:** `GET /participants/{event_id}`

**URL Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| event_id | integer | Yes | The event ID |

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| status | string | No | Filter by: attended, did_not_attend, all |
| sort_by | string | No | Sort by: name, email, attendance_status, registration_date |
| sort_direction | string | No | Sort direction: asc, desc |

**Response:**
```json
{
  "event": {
    "id": 1,
    "name": "Weekly Meeting",
    "event_date": "2025-09-20",
    "status": "completed"
  },
  "participants": [
    {
      "id": 1,
      "name": "John Doe",
      "email": "john@example.com",
      "attendance_status": "attended",
      "registration_date": "2025-09-15 10:30:00"
    }
  ],
  "statistics": {
    "total": 50,
    "attended": 45,
    "did_not_attend": 5,
    "attendance_rate": 90.0
  }
}
```

### 4. Get Participant History

Retrieve attendance history for a specific participant across multiple events.

**Endpoint:** `GET /participant/{client_id}/history`

**URL Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| client_id | integer | Yes | The participant/client ID |

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| start_date | date | No | Filter events from this date |
| end_date | date | No | Filter events until this date |
| per_page | integer | No | Results per page (1-100, default: 20) |

**Response:**
```json
{
  "data": [
    {
      "event_id": 5,
      "event_name": "Q3 Review",
      "event_date": "2025-09-25",
      "attendance_status": "attended",
      "registration_date": "2025-09-20 14:00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 20,
    "total": 45
  }
}
```

### 5. Export Attendance Data

Queue an export job for attendance data in CSV or PDF format.

**Endpoint:** `POST /export`

**Request Body:**
```json
{
  "format": "csv",
  "type": "history",
  "start_date": "2025-01-01",
  "end_date": "2025-09-27",
  "include_participants": false
}
```

**Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| format | string | Yes | Export format: csv, pdf |
| type | string | Yes | Export type: history, analytics, participants |
| start_date | date | Conditional | Required for history/analytics exports |
| end_date | date | Conditional | Required for history/analytics exports |
| event_id | integer | Conditional | Required for participants export |
| include_participants | boolean | No | Include participant details in history export |

**Response:**
```json
{
  "job_id": "export_123e4567-e89b-12d3-a456-426614174000",
  "message": "Export job has been queued for processing",
  "status_url": "http://domain.com/api/attendance/export/status/export_123e4567-e89b-12d3-a456-426614174000"
}
```

### 6. Check Export Status

Check the status of an export job.

**Endpoint:** `GET /export/status/{job_id}`

**URL Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| job_id | string | Yes | The export job ID |

**Response (Pending):**
```json
{
  "status": "pending",
  "created_at": "2025-09-27 10:30:00"
}
```

**Response (Processing):**
```json
{
  "status": "processing",
  "created_at": "2025-09-27 10:30:00"
}
```

**Response (Completed):**
```json
{
  "status": "completed",
  "filename": "exports/attendance_history_2025-09-27.csv",
  "download_url": "http://domain.com/api/attendance/export/download?file=exports/attendance_history_2025-09-27.csv",
  "created_at": "2025-09-27 10:30:00"
}
```

**Response (Failed):**
```json
{
  "status": "failed",
  "error": "Export generation failed",
  "created_at": "2025-09-27 10:30:00"
}
```

### 7. Download Export File

Download a completed export file.

**Endpoint:** `GET /export/download`

**Query Parameters:**
| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| file | string | Yes | The file path returned from export status |

**Response:**
- Binary file download with appropriate content-type headers

## Error Responses

### 400 Bad Request
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "start_date": ["The start date field must be a valid date."]
  }
}
```

### 401 Unauthorized
```json
{
  "message": "Unauthenticated."
}
```

### 403 Forbidden
```json
{
  "message": "This action is unauthorized."
}
```

### 404 Not Found
```json
{
  "message": "Resource not found."
}
```

### 422 Unprocessable Entity
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "format": ["The format field is required."]
  }
}
```

### 429 Too Many Requests
```json
{
  "message": "Too many requests."
}
```
Headers:
```
Retry-After: 60
```

## Example Usage

### cURL Example - Get Attendance History

```bash
curl -X GET "https://your-domain.com/api/attendance/history?start_date=2025-09-01&end_date=2025-09-30&per_page=10" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/json"
```

### JavaScript Example - Export Analytics

```javascript
const exportAnalytics = async () => {
  const response = await fetch('https://your-domain.com/api/attendance/export', {
    method: 'POST',
    headers: {
      'Authorization': 'Bearer YOUR_API_TOKEN',
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({
      format: 'pdf',
      type: 'analytics',
      start_date: '2025-01-01',
      end_date: '2025-09-27'
    })
  });

  const data = await response.json();
  console.log('Export job ID:', data.job_id);

  // Poll for status
  const checkStatus = async () => {
    const statusResponse = await fetch(data.status_url, {
      headers: {
        'Authorization': 'Bearer YOUR_API_TOKEN',
        'Accept': 'application/json'
      }
    });

    const status = await statusResponse.json();
    if (status.status === 'completed') {
      window.location.href = status.download_url;
    } else if (status.status === 'failed') {
      console.error('Export failed:', status.error);
    } else {
      setTimeout(checkStatus, 2000); // Check again in 2 seconds
    }
  };

  checkStatus();
};
```

## Notes

- All dates should be in ISO 8601 format (YYYY-MM-DD)
- Cached data may be up to 1 hour old for analytics endpoints
- Export files are automatically deleted after 24 hours
- Large exports are processed asynchronously in the background