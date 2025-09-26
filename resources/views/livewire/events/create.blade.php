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
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        /* Modern Card Styles */
        .modern-card {
            background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);
            border-radius: 16px;
            padding: 32px;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Form Input Styles */
        .modern-input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }

        .modern-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .modern-input:hover:not(:focus) {
            border-color: #cbd5e1;
        }

        .modern-textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            resize: vertical;
            min-height: 100px;
        }

        .modern-textarea:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .modern-select {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            cursor: pointer;
        }

        .modern-select:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Form Field Styles */
        .form-field {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .form-description {
            font-size: 12px;
            color: #64748b;
            margin-top: 6px;
        }

        .form-error {
            font-size: 12px;
            color: #dc2626;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Info Box Styles */
        .info-box {
            background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 100%);
            border: 2px solid #dbeafe;
            border-radius: 12px;
            padding: 20px;
            margin-top: 24px;
        }

        .info-box-title {
            font-size: 14px;
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box-text {
            font-size: 13px;
            color: #3730a3;
            line-height: 1.6;
        }

        .info-box-list {
            margin-top: 12px;
            space-y: 6px;
        }

        .info-box-list li {
            font-size: 13px;
            color: #4338ca;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 0;
        }

        .info-box-list li::before {
            content: '';
            width: 20px;
            height: 20px;
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
            padding: 10px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(99, 102, 241, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: white;
            color: #64748b;
            padding: 10px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            border: 2px solid #e2e8f0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-1px);
        }

        /* Animations */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-up {
            animation: slideUp 0.5s ease forwards;
        }

        /* Dark mode adjustments */
        @media (prefers-color-scheme: dark) {
            .modern-card {
                background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
                border-color: rgba(255, 255, 255, 0.1);
            }

            .modern-input,
            .modern-textarea,
            .modern-select {
                background: #1e293b;
                border-color: #334155;
                color: #f1f5f9;
            }

            .modern-input:focus,
            .modern-textarea:focus,
            .modern-select:focus {
                border-color: #818cf8;
                box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.1);
            }

            .form-label {
                color: #f1f5f9;
            }

            .form-description {
                color: #94a3b8;
            }

            .info-box {
                background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
                border-color: #3b82f6;
            }

            .info-box-title {
                color: #dbeafe;
            }

            .info-box-text {
                color: #bfdbfe;
            }

            .info-box-list li {
                color: #93c5fd;
            }

            .btn-secondary {
                background: #1e293b;
                border-color: #334155;
                color: #cbd5e1;
            }

            .btn-secondary:hover {
                background: #334155;
                border-color: #475569;
            }
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Create New Event
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Schedule a new Tuesday meeting event with automated email campaigns</p>
            </div>
            <button onclick="window.location.href='/events'"
                class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-all duration-200 flex items-center gap-2 text-sm">
                <flux:icon name="arrow-left" class="w-4 h-4" />
                Back to Events
            </button>
        </div>
    </div>

    <!-- Main Form Card -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.1s;">
        <form wire:submit="save">
            <!-- Event Details Section -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center">
                        <flux:icon name="calendar" class="w-4 h-4 text-white" />
                    </div>
                    Event Information
                </h2>

                <div class="form-field">
                    <label class="form-label" for="name">Event Name *</label>
                    <input
                        wire:model="name"
                        id="name"
                        type="text"
                        class="modern-input"
                        placeholder="Weekly Team Meeting"
                        required
                    />
                    @error('name')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="form-field">
                        <label class="form-label" for="event_date">Event Date *</label>
                        <select
                            wire:model.live="event_date"
                            id="event_date"
                            class="modern-select"
                            required
                        >
                            <option value="">Select a Tuesday</option>
                            @foreach($availableTuesdays as $date)
                                <option value="{{ $date }}">
                                    {{ \Carbon\Carbon::parse($date)->format('F j, Y') }} (Tuesday)
                                </option>
                            @endforeach
                        </select>
                        <div class="form-description">Events can only be scheduled on Tuesdays</div>
                        @error('event_date')
                            <div class="form-error">
                                <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="event_time">Event Time *</label>
                        <input
                            wire:model="event_time"
                            id="event_time"
                            type="time"
                            class="modern-input"
                            required
                        />
                        @error('event_time')
                            <div class="form-error">
                                <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
                </div>

                <div class="form-field">
                    <label class="form-label" for="timezone">Timezone *</label>
                    <select
                        wire:model="timezone"
                        id="timezone"
                        class="modern-select"
                        required
                    >
                        @foreach($timezones as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('timezone')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            </div>

            <!-- Meeting Details Section -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-500 flex items-center justify-center">
                        <flux:icon name="video-camera" class="w-4 h-4 text-white" />
                    </div>
                    Meeting Details
                </h2>

                <div class="form-field">
                    <label class="form-label" for="meeting_link">Meeting Link *</label>
                    <input
                        wire:model="meeting_link"
                        id="meeting_link"
                        type="url"
                        class="modern-input"
                        placeholder="https://zoom.us/j/123456789"
                        required
                    />
                    <div class="form-description">Zoom, Teams, or other meeting URL</div>
                    @error('meeting_link')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="form-field">
                    <label class="form-label" for="description">Description</label>
                    <textarea
                        wire:model="description"
                        id="description"
                        class="modern-textarea"
                        placeholder="Optional event description or agenda"
                    ></textarea>
                    @error('description')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="form-field">
                    <label class="form-label" for="max_participants">Maximum Participants</label>
                    <input
                        wire:model="max_participants"
                        id="max_participants"
                        type="number"
                        min="1"
                        max="1000"
                        class="modern-input"
                        placeholder="Leave empty for unlimited"
                    />
                    <div class="form-description">Optional participant limit</div>
                    @error('max_participants')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-gray-200 flex items-center justify-between">
                <button type="button" class="btn-secondary" onclick="window.location.href='/events'">
                    <flux:icon name="x-mark" class="w-4 h-4" />
                    Cancel
                </button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                    <flux:icon name="plus" class="w-4 h-4" />
                    Create Event
                    <span wire:loading wire:target="save" class="ml-2">
                        <flux:icon name="arrow-path" class="w-4 h-4 animate-spin" />
                    </span>
                </button>
            </div>
        </form>
    </div>

    <!-- Email Scheduling Info Box -->
    <div class="info-box animate-slide-up" style="animation-delay: 0.2s;">
        <h3 class="info-box-title">
            <flux:icon name="envelope" class="w-5 h-5" />
            Automatic Email Scheduling
        </h3>
        <p class="info-box-text">
            When participants register for this event, they will automatically receive:
        </p>
        <ul class="info-box-list">
            <li>
                <flux:icon name="check" class="w-4 h-4 text-white" style="margin-left: 3px;" />
                Welcome email (5 days before the event)
            </li>
            <li>
                <flux:icon name="check" class="w-4 h-4 text-white" style="margin-left: 3px;" />
                Reminder email (1 day before the event)
            </li>
            <li>
                <flux:icon name="check" class="w-4 h-4 text-white" style="margin-left: 3px;" />
                Post-event email (based on attendance)
            </li>
            <li>
                <flux:icon name="check" class="w-4 h-4 text-white" style="margin-left: 3px;" />
                Follow-up email (1 day after the event)
            </li>
        </ul>
    </div>

</div>