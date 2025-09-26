<?php

use App\Models\Event;
use App\Services\EventService;
use Carbon\Carbon;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\Attributes\Rule;

new class extends Component {
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|date|after:today')]
    public string $event_date = '';

    #[Validate('required|date_format:H:i')]
    public string $event_time = '14:00';

    #[Validate('required|string|timezone')]
    public string $timezone = 'America/New_York';

    #[Validate('required|url|max:500')]
    public string $meeting_link = '';

    #[Validate('nullable|string|max:1000')]
    public ?string $description = '';

    #[Validate('nullable|integer|min:1|max:1000')]
    public ?int $max_participants = null;

    public bool $saved = false;

    public function save()
    {
        // Prevent double submission
        if ($this->saved) {
            return;
        }

        $this->validate();

        // Additional validation for Tuesday
        if (!$this->isValidTuesday($this->event_date)) {
            $this->addError('event_date', 'Events can only be scheduled on Tuesdays.');
            return;
        }

        // Additional validation for future date
        if (!$this->isFutureDate($this->event_date)) {
            $this->addError('event_date', 'Event date must be in the future.');
            return;
        }

        // Trim input data
        $this->name = trim($this->name);
        $this->meeting_link = trim($this->meeting_link);
        $this->description = $this->description ? trim($this->description) : null;

        // Create the event
        $event = Event::create([
            'name' => $this->name,
            'event_date' => $this->event_date,
            'event_time' => $this->event_time,
            'timezone' => $this->timezone,
            'meeting_link' => $this->meeting_link,
            'description' => $this->description,
            'max_participants' => $this->max_participants,
            'status' => 'active',
            'attendance_updated' => false,
        ]);

        // Log activity
        $event->logActivity('created', [
            'created_by' => auth()->id(),
            'initial_data' => $event->toArray()
        ]);

        $this->saved = true;

        // Dispatch event
        $this->dispatch('event-created', eventId: $event->id);

        // Flash success message
        session()->flash('success', 'Event created successfully! Email campaigns will be scheduled when participants register.');

        // Redirect to events list
        $this->redirect('/events', navigate: true);
    }

    protected function isValidTuesday(string $date): bool
    {
        return Carbon::parse($date)->isTuesday();
    }

    protected function isFutureDate(string $date): bool
    {
        return Carbon::parse($date)->isFuture();
    }

    public function updatedEventDate($value)
    {
        if ($value && !$this->isValidTuesday($value)) {
            $this->addError('event_date', 'Please select a Tuesday.');
        }
    }

    public function with(): array
    {
        // Generate array of available Tuesdays for the next 3 months
        $tuesdays = [];
        $start = now()->next('Tuesday');
        $end = now()->addMonths(3);

        while ($start <= $end) {
            $tuesdays[] = $start->format('Y-m-d');
            $start = $start->addWeek();
        }

        return [
            'availableTuesdays' => $tuesdays,
            'timezones' => [
                'America/New_York' => 'Eastern Time',
                'America/Chicago' => 'Central Time',
                'America/Denver' => 'Mountain Time',
                'America/Los_Angeles' => 'Pacific Time',
                'America/Phoenix' => 'Arizona Time',
                'America/Anchorage' => 'Alaska Time',
                'Pacific/Honolulu' => 'Hawaii Time',
            ]
        ];
    }
}; ?>

<div>
    <flux:card>
        <flux:card.header>
            <flux:card.title>Create Event</flux:card.title>
            <flux:card.description>Schedule a new Tuesday meeting event</flux:card.description>
        </flux:card.header>

        <flux:card.body>
            <form wire:submit="save" class="space-y-6">
                <flux:field>
                    <flux:label for="name">Event Name</flux:label>
                    <flux:input
                        wire:model="name"
                        id="name"
                        type="text"
                        placeholder="Weekly Team Meeting"
                        required
                    />
                    <flux:error name="name" />
                </flux:field>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <flux:field>
                        <flux:label for="event_date">Event Date</flux:label>
                        <flux:select
                            wire:model.live="event_date"
                            id="event_date"
                            required
                        >
                            <option value="">Select a Tuesday</option>
                            @foreach($availableTuesdays as $date)
                                <option value="{{ $date }}">
                                    {{ \Carbon\Carbon::parse($date)->format('F j, Y') }} (Tuesday)
                                </option>
                            @endforeach
                        </flux:select>
                        <flux:description>Events can only be scheduled on Tuesdays</flux:description>
                        <flux:error name="event_date" />
                    </flux:field>

                    <flux:field>
                        <flux:label for="event_time">Event Time</flux:label>
                        <flux:input
                            wire:model="event_time"
                            id="event_time"
                            type="time"
                            required
                        />
                        <flux:error name="event_time" />
                    </flux:field>
                </div>

                <flux:field>
                    <flux:label for="timezone">Timezone</flux:label>
                    <flux:select
                        wire:model="timezone"
                        id="timezone"
                        required
                    >
                        @foreach($timezones as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="timezone" />
                </flux:field>

                <flux:field>
                    <flux:label for="meeting_link">Meeting Link</flux:label>
                    <flux:input
                        wire:model="meeting_link"
                        id="meeting_link"
                        type="url"
                        placeholder="https://zoom.us/j/123456789"
                        required
                    />
                    <flux:description>Zoom, Teams, or other meeting URL</flux:description>
                    <flux:error name="meeting_link" />
                </flux:field>

                <flux:field>
                    <flux:label for="description">Description</flux:label>
                    <flux:textarea
                        wire:model="description"
                        id="description"
                        rows="3"
                        placeholder="Optional event description or agenda"
                    />
                    <flux:error name="description" />
                </flux:field>

                <flux:field>
                    <flux:label for="max_participants">Maximum Participants</flux:label>
                    <flux:input
                        wire:model="max_participants"
                        id="max_participants"
                        type="number"
                        min="1"
                        max="1000"
                        placeholder="Leave empty for unlimited"
                    />
                    <flux:description>Optional participant limit</flux:description>
                    <flux:error name="max_participants" />
                </flux:field>

                <flux:separator />

                <div class="flex items-center justify-between">
                    <flux:button type="button" variant="secondary" wire:navigate href="/events">
                        Cancel
                    </flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        <flux:icon.plus class="w-4 h-4 mr-2" />
                        Create Event
                    </flux:button>
                </div>
            </form>
        </flux:card.body>
    </flux:card>

    <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
        <h3 class="text-sm font-medium text-blue-900 dark:text-blue-100 mb-2">Automatic Email Scheduling</h3>
        <p class="text-sm text-blue-700 dark:text-blue-200">
            When participants register for this event, they will automatically receive:
        </p>
        <ul class="mt-2 space-y-1 text-sm text-blue-600 dark:text-blue-300">
            <li>• Welcome email (5 days before)</li>
            <li>• Reminder email (1 day before)</li>
            <li>• Post-event email (based on attendance)</li>
            <li>• Follow-up email (1 day after)</li>
        </ul>
    </div>

    @if (session()->has('success'))
        <flux:toast type="success">
            {{ session('success') }}
        </flux:toast>
    @endif
</div>