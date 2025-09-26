# API Specification

This is the API specification for the spec detailed in @.agent-os/specs/2025-09-26-event-management-system/spec.md

> Created: 2025-09-26
> Version: 1.0.0

## Routes

### Event Routes

```php
// routes/web.php (authenticated routes)
Route::middleware(['auth', 'workos'])->group(function () {
    // Event management routes
    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::patch('/events/{event}/status', [EventController::class, 'updateStatus'])->name('events.update-status');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');

    // Client registration routes
    Route::get('/events/{event}/participants', [ParticipantController::class, 'index'])->name('events.participants');
    Route::get('/events/{event}/participants/create', [ParticipantController::class, 'create'])->name('events.participants.create');
    Route::post('/events/{event}/participants', [ParticipantController::class, 'store'])->name('events.participants.store');
    Route::patch('/participants/{client}', [ParticipantController::class, 'update'])->name('participants.update');
    Route::delete('/participants/{client}', [ParticipantController::class, 'destroy'])->name('participants.destroy');
    Route::get('/events/{event}/participants/export', [ParticipantController::class, 'export'])->name('events.participants.export');
});
```

## Livewire Endpoints

Since we're using Livewire, most interactions will be through Livewire components rather than traditional API endpoints. The components will handle:

### Event Creation Component
**Component**: `App\Livewire\Events\Create`
**Actions**:
- `save()`: Validate and create event with email jobs
- `validateDate()`: Real-time date validation (future dates only)
- `cancel()`: Reset form and redirect

### Event Dashboard Component
**Component**: `App\Livewire\Events\Dashboard`
**Actions**:
- `loadEvents()`: Fetch paginated events with relationships
- `updateStatus($eventId, $status)`: Change event status
- `refreshData()`: Poll for updates
- `filterByStatus($status)`: Filter dashboard view
- `navigateToParticipants($eventId)`: Redirect to participant management

### Client Registration Component
**Component**: `App\Livewire\Events\RegisterClient`
**Actions**:
- `save()`: Validate and register client for event
- `checkDuplicate()`: Real-time duplicate email checking
- `resetForm()`: Clear form after successful registration

### Participant Management Component
**Component**: `App\Livewire\Events\Participants`
**Actions**:
- `loadParticipants()`: Fetch paginated participant list
- `updateParticipant($clientId, $field, $value)`: Inline edit participant details
- `deleteParticipant($clientId)`: Soft delete with confirmation
- `searchParticipants($query)`: Real-time search by name/email
- `exportToCSV()`: Generate CSV download

## Controller Methods

### EventController

```php
namespace App\Http\Controllers;

class EventController extends Controller
{
    /**
     * GET /events
     * Display event dashboard
     */
    public function index()
    {
        // Return Livewire dashboard component view
        return view('events.index');
    }

    /**
     * GET /events/create
     * Show event creation form
     */
    public function create()
    {
        // Return Livewire create component view
        return view('events.create');
    }

    /**
     * POST /events
     * Store new event (fallback for non-Livewire)
     */
    public function store(StoreEventRequest $request)
    {
        // Validate date is in future
        // Create event
        // Schedule email jobs
        // Log activity
        // Redirect to dashboard
    }

    /**
     * GET /events/{event}
     * Show event details
     */
    public function show(Event $event)
    {
        // Load relationships
        // Return detail view
    }

    /**
     * PATCH /events/{event}/status
     * Update event status
     */
    public function updateStatus(Event $event, Request $request)
    {
        // Validate status
        // Update event
        // Handle cascading effects
        // Log activity
        // Return response
    }

    /**
     * DELETE /events/{event}
     * Soft delete event
     */
    public function destroy(Event $event)
    {
        // Cancel pending email jobs
        // Soft delete event
        // Log activity
        // Redirect to dashboard
    }
}
```

### ParticipantController

```php
namespace App\Http\Controllers;

class ParticipantController extends Controller
{
    /**
     * GET /events/{event}/participants
     * Display participant list
     */
    public function index(Event $event)
    {
        // Return Livewire participants component view
        return view('events.participants', compact('event'));
    }

    /**
     * GET /events/{event}/participants/create
     * Show registration form
     */
    public function create(Event $event)
    {
        // Return Livewire register component view
        return view('events.register-client', compact('event'));
    }

    /**
     * POST /events/{event}/participants
     * Register new participant
     */
    public function store(Event $event, StoreParticipantRequest $request)
    {
        // Validate email uniqueness
        // Create client record
        // Add to email job recipients
        // Send confirmation email
        // Redirect to participant list
    }

    /**
     * PATCH /participants/{client}
     * Update participant details
     */
    public function update(Client $client, UpdateParticipantRequest $request)
    {
        // Update client details
        // Log changes
        // Return response
    }

    /**
     * DELETE /participants/{client}
     * Remove participant
     */
    public function destroy(Client $client)
    {
        // Soft delete client
        // Remove from pending email jobs
        // Log activity
        // Return response
    }

    /**
     * GET /events/{event}/participants/export
     * Export participant list as CSV
     */
    public function export(Event $event)
    {
        // Generate CSV with participant data
        // Return download response
    }
}
```

## Service Layer

### EventService

```php
namespace App\Services;

class EventService
{
    /**
     * Create event with email job scheduling
     */
    public function createEventWithEmailJobs(array $eventData): Event
    {
        // Validate date is in future
        // Create event
        // Calculate email dates
        // Create email jobs
        // Return event
    }

    /**
     * Calculate email send dates based on event date
     */
    public function calculateEmailDates(Carbon $eventDate): array
    {
        return [
            'welcome' => $eventDate->copy()->subDays(5),
            'reminder' => $eventDate->copy()->subDays(1),
            'success' => $eventDate->copy()->setTime(20, 0),
            'no_show' => $eventDate->copy()->setTime(20, 0),
            'follow_up' => $eventDate->copy()->addDays(1),
        ];
    }

    /**
     * Update event status with cascading effects
     */
    public function updateEventStatus(Event $event, string $status): void
    {
        // Update event status
        // Handle email job updates
        // Log activity
    }
}
```

### ParticipantService

```php
namespace App\Services;

class ParticipantService
{
    /**
     * Register client for event with email enrollment
     */
    public function registerClientForEvent(Event $event, array $clientData): Client
    {
        // Check for duplicate email in event
        // Create client record
        // Create email job entries for all 5 campaigns
        // Send registration confirmation
        // Return client
    }

    /**
     * Create email jobs for registered client
     */
    public function createClientEmailJobs(Client $client, Event $event): void
    {
        // Get calculated email dates from event
        // Create email_jobs entries for client
        // Set status as pending
    }

    /**
     * Remove client from event
     */
    public function removeClientFromEvent(Client $client): void
    {
        // Soft delete client
        // Cancel pending email jobs
        // Log removal activity
    }
}
```

## Request Validation

### StoreEventRequest

```php
namespace App\Http\Requests;

class StoreEventRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => [
                'required',
                'date',
                'after:today',
            ],
            'event_time' => 'required|date_format:H:i',
            'timezone' => 'required|timezone',
            'meeting_link' => 'required|url',
            'max_capacity' => 'nullable|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'event_date.required' => 'Event date is required',
            'event_date.after' => 'Event must be scheduled in the future',
        ];
    }
}
```

## Response Formats

### Event List Response
```json
{
    "data": [
        {
            "id": 1,
            "name": "Weekly Community Meeting",
            "event_date": "2025-10-01",
            "event_time": "14:00:00",
            "status": "active",
            "registrations_count": 45,
            "email_jobs": {
                "total": 5,
                "sent": 2,
                "pending": 3
            }
        }
    ],
    "meta": {
        "current_page": 1,
        "total": 25
    }
}
```

### Event Detail Response
```json
{
    "data": {
        "id": 1,
        "name": "Weekly Community Meeting",
        "description": "Our weekly community gathering",
        "event_date": "2025-10-01",
        "event_time": "14:00:00",
        "timezone": "America/New_York",
        "meeting_link": "https://zoom.us/j/123456789",
        "status": "active",
        "max_capacity": 100,
        "created_by": 1,
        "registrations": [...],
        "email_jobs": [...],
        "activity_logs": [...]
    }
}
```

## Error Handling

- **422**: Validation errors (past date, invalid format)
- **404**: Event not found
- **403**: Unauthorized access
- **409**: Conflict (e.g., cancelling already completed event)
- **500**: Server error (email job creation failure)