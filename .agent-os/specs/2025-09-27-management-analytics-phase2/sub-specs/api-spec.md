# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-27-management-analytics-phase2/spec.md

## API Endpoints

### Event Management Endpoints

#### POST /api/events/recurring
**Purpose:** Create recurring events based on specified pattern
**Parameters:**
- title (string, required)
- event_date (date, required) - First occurrence date
- recurrence_pattern (enum: weekly|bi-weekly|monthly, required)
- recurrence_end_date (date, optional)
- description (string, optional)
- meeting_link (string, optional)
**Response:** JSON array of created event objects
**Errors:** 400 Invalid pattern, 422 Validation error

#### PUT /api/events/{id}/modify
**Purpose:** Modify existing event with participant notification
**Parameters:**
- title (string, optional)
- event_date (date, optional)
- description (string, optional)
- meeting_link (string, optional)
- notify_participants (boolean, default: true)
**Response:** Updated event object with modification status
**Errors:** 404 Event not found, 422 Validation error

#### POST /api/events/{id}/cancel
**Purpose:** Cancel event and notify participants
**Parameters:**
- reason (string, required)
- notify_participants (boolean, default: true)
**Response:** Cancellation confirmation with notification status
**Errors:** 404 Event not found, 409 Event already cancelled

### Email Template Endpoints

#### GET /api/email-templates
**Purpose:** List all email templates
**Parameters:**
- type (enum, optional) - Filter by template type
- is_active (boolean, optional) - Filter active/inactive
**Response:** Paginated list of template objects
**Errors:** None

#### GET /api/email-templates/{id}
**Purpose:** Get single template details
**Parameters:** None
**Response:** Template object with variables list
**Errors:** 404 Template not found

#### POST /api/email-templates
**Purpose:** Create new email template
**Parameters:**
- name (string, required)
- type (enum, required)
- subject (string, required)
- body (text, required)
- variables (json, optional)
**Response:** Created template object
**Errors:** 422 Validation error, 409 Duplicate slug

#### PUT /api/email-templates/{id}
**Purpose:** Update existing template
**Parameters:**
- name (string, optional)
- subject (string, optional)
- body (text, optional)
- is_active (boolean, optional)
**Response:** Updated template object
**Errors:** 404 Template not found, 422 Validation error

#### POST /api/email-templates/{id}/preview
**Purpose:** Preview template with sample data
**Parameters:**
- participant_id (integer, optional) - Use real participant data
- mock_data (json, optional) - Use mock variable values
**Response:** Rendered HTML preview
**Errors:** 404 Template not found, 400 Missing required variables

#### POST /api/email-templates/{id}/test
**Purpose:** Send test email using template
**Parameters:**
- recipient_email (email, required)
- participant_id (integer, optional)
**Response:** Test email status
**Errors:** 404 Template not found, 500 Email send failure

### Analytics Endpoints

#### GET /api/analytics/emails
**Purpose:** Get email analytics overview
**Parameters:**
- event_id (integer, optional)
- date_from (date, optional)
- date_to (date, optional)
- status (enum, optional)
**Response:** Analytics summary with metrics
**Errors:** None

#### GET /api/analytics/emails/{id}
**Purpose:** Get detailed analytics for specific email
**Parameters:** None
**Response:** Detailed email tracking information
**Errors:** 404 Email not found

#### GET /api/analytics/dashboard
**Purpose:** Get dashboard metrics
**Parameters:**
- period (enum: today|week|month|all, default: week)
**Response:** Dashboard statistics object
**Errors:** None

#### POST /api/analytics/emails/{id}/retry
**Purpose:** Retry failed email delivery
**Parameters:** None
**Response:** Retry status and new job ID
**Errors:** 404 Email not found, 409 Not in failed state

## Livewire Component Routes

### Event Management
- /events/recurring - Recurring event creation interface
- /events/{id}/edit - Event modification form
- /events/{id}/cancel - Event cancellation dialog

### Template Management
- /email-templates - Template listing and management
- /email-templates/create - New template form
- /email-templates/{id}/edit - Template editor
- /email-templates/{id}/preview - Template preview modal

### Analytics Dashboard
- /analytics - Main analytics dashboard
- /analytics/emails - Email delivery reports
- /analytics/failed - Failed email management

## Controller Implementation

### RecurringEventController
- generateOccurrences() - Calculate event dates based on pattern
- scheduleEmailJobs() - Create email jobs for each occurrence
- validateRecurrencePattern() - Ensure valid pattern and dates

### EmailTemplateController
- renderTemplate() - Process Blade template with variables
- validateVariables() - Check required variables present
- duplicateTemplate() - Create template copy for editing

### EmailAnalyticsController
- aggregateMetrics() - Calculate summary statistics
- trackDeliveryStatus() - Update email status from webhooks
- processRetryQueue() - Handle failed email retries

## Middleware Requirements
- WorkOS authentication for all endpoints
- Rate limiting on test email endpoints (5 per minute)
- CSRF protection for modification endpoints
- Permission checks for template management