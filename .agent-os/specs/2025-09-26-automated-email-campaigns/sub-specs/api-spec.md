# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-26-automated-email-campaigns/spec.md

> Created: 2025-09-26
> Version: 1.0.0

## Endpoints

### GET /api/email-campaigns

**Purpose:** Retrieve list of email campaigns with filtering and pagination
**Parameters:**
- `event_id` (optional): Filter by specific event
- `status` (optional): Filter by campaign status (scheduled, processing, completed, failed)
- `date_from` (optional): Filter campaigns scheduled after this date
- `date_to` (optional): Filter campaigns scheduled before this date
- `page` (optional): Page number for pagination
- `per_page` (optional): Items per page (default: 25)

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "event_id": 5,
      "campaign_type": "reminder_5day",
      "status": "scheduled",
      "scheduled_at": "2025-10-01T10:00:00Z",
      "processed_at": null,
      "event": {
        "id": 5,
        "title": "Weekly Tuesday Meeting",
        "scheduled_for": "2025-10-06T14:00:00Z"
      },
      "email_count": 45,
      "emails_sent": 0
    }
  ],
  "links": {...},
  "meta": {
    "current_page": 1,
    "total": 150
  }
}
```

**Errors:**
- 401: Unauthorized
- 422: Invalid filter parameters

### POST /api/email-campaigns/{campaign_id}/process

**Purpose:** Manually trigger processing of a scheduled email campaign
**Parameters:**
- `campaign_id` (required): Campaign ID to process

**Response:**
```json
{
  "message": "Campaign processing initiated",
  "campaign_id": 1,
  "emails_queued": 45
}
```

**Errors:**
- 404: Campaign not found
- 409: Campaign already processed or in processing
- 401: Unauthorized

### GET /api/email-logs

**Purpose:** Retrieve detailed email delivery logs
**Parameters:**
- `client_id` (optional): Filter by recipient
- `event_id` (optional): Filter by event
- `email_type` (optional): Filter by email type
- `status` (optional): Filter by delivery status
- `date_from` (optional): Emails sent after this date
- `date_to` (optional): Emails sent before this date
- `page` (optional): Page number
- `per_page` (optional): Items per page (default: 50)

**Response:**
```json
{
  "data": [
    {
      "id": 1234,
      "campaign_id": 1,
      "client_id": 100,
      "event_id": 5,
      "email_type": "reminder_5day",
      "recipient_email": "user@example.com",
      "subject": "Reminder: Weekly Meeting in 5 Days",
      "status": "sent",
      "sent_at": "2025-10-01T10:05:23Z",
      "client": {
        "id": 100,
        "name": "John Doe",
        "email": "user@example.com"
      }
    }
  ],
  "meta": {
    "total_sent": 120,
    "total_failed": 3,
    "total_pending": 25
  }
}
```

**Errors:**
- 401: Unauthorized
- 422: Invalid parameters

### POST /api/events/{event_id}/record-attendance

**Purpose:** Record attendance for an event and trigger attendance-based emails
**Parameters:**
- `event_id` (required): Event ID
- `attendees` (required): Array of client IDs who attended
```json
{
  "attendees": [100, 101, 105, 108]
}
```

**Response:**
```json
{
  "message": "Attendance recorded successfully",
  "attended_count": 4,
  "absent_count": 41,
  "emails_queued": {
    "thank_you": 4,
    "missed_event": 41
  }
}
```

**Errors:**
- 404: Event not found
- 409: Attendance already recorded
- 422: Invalid attendee IDs
- 401: Unauthorized

### GET /api/email-campaigns/{campaign_id}/preview

**Purpose:** Preview email content that will be sent for a campaign
**Parameters:**
- `campaign_id` (required): Campaign ID
- `client_id` (optional): Preview for specific client

**Response:**
```json
{
  "campaign_id": 1,
  "campaign_type": "reminder_5day",
  "preview": {
    "subject": "Reminder: Weekly Tuesday Meeting in 5 Days",
    "html_content": "<html>...</html>",
    "text_content": "Plain text version...",
    "recipient_count": 45
  }
}
```

**Errors:**
- 404: Campaign not found
- 401: Unauthorized

### DELETE /api/email-campaigns/{campaign_id}

**Purpose:** Cancel a scheduled email campaign
**Parameters:**
- `campaign_id` (required): Campaign ID to cancel

**Response:**
```json
{
  "message": "Campaign cancelled successfully",
  "campaign_id": 1
}
```

**Errors:**
- 404: Campaign not found
- 409: Campaign already processed or processing
- 401: Unauthorized

## Controllers

### EmailCampaignController
- `index()`: List and filter email campaigns
- `process()`: Manually trigger campaign processing
- `preview()`: Generate email preview for campaign
- `destroy()`: Cancel scheduled campaign

### EmailLogController
- `index()`: List and filter email delivery logs
- `show()`: Get detailed log for specific email

### EventAttendanceController
- `recordAttendance()`: Record event attendance and trigger conditional emails

## Integration Points

- **Queue System**: All email sending operations dispatch Laravel jobs to the queue
- **Event Listeners**: Listen for Event model creation to automatically schedule campaigns
- **Scheduled Commands**: Cron job to process due campaigns every minute
- **Webhook Handler**: Process email service provider webhooks for delivery status updates