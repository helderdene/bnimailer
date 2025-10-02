# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-29-user-data-isolation/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## API Modifications for User Isolation

### Authentication Middleware
All API routes must include the `auth:sanctum` or `auth` middleware to ensure user context is available.

### Event Management Endpoints

#### GET /api/events
**Purpose:** Retrieve all events for the authenticated user
**Response:** List of events filtered by auth()->id()
**Query Parameters:**
- `status`: Filter by event status
- `date_from`: Filter by start date
- `date_to`: Filter by end date

#### POST /api/events
**Purpose:** Create a new event for the authenticated user
**Request Body:** Event details (name, date, description)
**Validation:** Automatically assigns user_id from auth()->id()

#### GET /api/events/{id}
**Purpose:** Retrieve specific event if owned by user
**Authorization:** Must verify event->user_id === auth()->id()
**Errors:** 404 if event not found or not owned by user

#### PUT /api/events/{id}
**Purpose:** Update event if owned by user
**Authorization:** Must verify ownership before update
**Request Body:** Updated event details

#### DELETE /api/events/{id}
**Purpose:** Delete event if owned by user
**Authorization:** Must verify ownership before deletion

### Client Management Endpoints

#### GET /api/clients
**Purpose:** Retrieve all clients for the authenticated user
**Response:** List of clients filtered by user_id
**Query Parameters:**
- `event_id`: Filter by associated event
- `search`: Search by name or email

#### POST /api/clients
**Purpose:** Register a new client for user's events
**Validation:**
- Verify event ownership if event_id provided
- Check email uniqueness within user's scope

#### GET /api/clients/{id}
**Purpose:** Retrieve specific client if owned by user
**Authorization:** Must verify client->user_id === auth()->id()

### Email Template Endpoints

#### GET /api/templates/defaults
**Purpose:** Retrieve all default system templates
**Response:** Read-only list of default templates
**Authorization:** Any authenticated user

#### GET /api/templates
**Purpose:** Retrieve user's customized templates
**Response:** Templates filtered by user_id
**Query Parameters:**
- `type`: Filter by template type
- `include_defaults`: Include default templates in response

#### POST /api/templates/customize/{default_id}
**Purpose:** Create a user copy of a default template
**Process:**
1. Copy default template to user's templates
2. Assign user_id to the copy
3. Allow modifications
**Response:** New user template with default_template_id reference

#### PUT /api/templates/{id}
**Purpose:** Update user's customized template
**Authorization:** Must verify template->user_id === auth()->id()
**Validation:** Cannot modify default templates

### Analytics Endpoints

#### GET /api/analytics/dashboard
**Purpose:** Retrieve user's dashboard metrics
**Response:** User-specific counts and statistics
- Total events (user's only)
- Total clients (user's only)
- Email campaign metrics (user's only)

#### GET /api/analytics/events/{id}/report
**Purpose:** Generate report for specific event
**Authorization:** Must verify event ownership
**Response:** Attendance and email delivery metrics

### Authorization Policies

All endpoints implement the following authorization checks:

```php
// In Controller methods
public function show($id)
{
    $resource = Model::where('user_id', auth()->id())
                     ->findOrFail($id);
    return response()->json($resource);
}

// In Form Requests
public function authorize()
{
    return $this->route('model')->user_id === auth()->id();
}
```

### Error Responses

#### 403 Forbidden
Returned when user tries to access another user's resource
```json
{
    "message": "You are not authorized to access this resource",
    "error": "forbidden"
}
```

#### 404 Not Found
Returned for resources that don't exist OR belong to another user
```json
{
    "message": "Resource not found",
    "error": "not_found"
}
```

### Rate Limiting

Apply per-user rate limiting:
- 60 requests per minute per user for read operations
- 30 requests per minute per user for write operations
- Separate buckets per authenticated user ID

## Livewire Components API Adjustments

### Component Authorization
All Livewire components must scope queries:
```php
public function mount()
{
    $this->events = Event::where('user_id', auth()->id())->get();
}
```

### Real-time Updates
Livewire broadcasting channels must include user context:
```php
// Channel authorization
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return $user->id === (int) $userId;
});
```