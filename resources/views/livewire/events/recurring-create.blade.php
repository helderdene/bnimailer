<?php

use App\Models\Event;
use App\Services\RecurringEventService;
use Carbon\Carbon;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new class extends Component {
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|date|after:today')]
    public string $event_date = '';

    #[Validate('required|date_format:H:i')]
    public string $event_time = '14:00';

    #[Validate('required|string|timezone')]
    public string $timezone = 'Asia/Manila';

    #[Validate('nullable|url|max:500')]
    public string $meeting_link = '';

    #[Validate('nullable|string|max:1000')]
    public string $description = '';

    #[Validate('required|in:none,weekly,bi-weekly,monthly')]
    public string $recurrence_pattern = 'none';

    #[Validate('nullable|date|after:event_date')]
    public ?string $recurrence_end_date = '';

    #[Validate('nullable|integer|min:1|max:1000')]
    public ?int $max_participants = null;

    public bool $duplicate_participants = false;
    public array $preview_dates = [];
    public bool $show_preview = false;

    public function mount(): void
    {
        // Set default dates
        $tomorrow = Carbon::tomorrow();
        $this->event_date = $tomorrow->format('Y-m-d');
        $this->recurrence_end_date = $tomorrow->copy()->addMonths(3)->format('Y-m-d');
    }

    public function updated($property): void
    {
        if (in_array($property, ['event_date', 'recurrence_pattern', 'recurrence_end_date'])) {
            $this->generatePreview();
        }
    }

    public function generatePreview(): void
    {
        if ($this->recurrence_pattern === 'none') {
            $this->preview_dates = [];
            $this->show_preview = false;
            return;
        }

        try {
            $service = new RecurringEventService();
            $startDate = Carbon::parse($this->event_date);
            $endDate = $this->recurrence_end_date ? Carbon::parse($this->recurrence_end_date) : $startDate->copy()->addMonths(3);

            $dates = $service->calculateRecurringDates($startDate, $endDate, $this->recurrence_pattern);
            $this->preview_dates = $dates->map(fn($date) => $date->format('l, F j, Y'))->toArray();
            $this->show_preview = true;
        } catch (\Exception $e) {
            $this->preview_dates = [];
            $this->show_preview = false;
        }
    }

    public function create(): void
    {
        $this->validate();

        // Date validation is handled by the validation rules
        $eventDate = Carbon::parse($this->event_date);

        try {
            // Create parent event
            $parentEvent = Event::create([
                'name' => $this->name,
                'event_date' => $this->event_date,
                'event_time' => $this->event_time . ':00',
                'timezone' => $this->timezone,
                'meeting_link' => $this->meeting_link,
                'description' => $this->description,
                'recurrence_pattern' => $this->recurrence_pattern,
                'recurrence_end_date' => $this->recurrence_end_date ?: null,
                'max_participants' => $this->max_participants,
                'status' => 'active',
                'attendance_updated' => false,
                'is_recurring' => $this->recurrence_pattern !== 'none',
            ]);

            // Create recurring events if pattern is set
            if ($this->recurrence_pattern !== 'none') {
                $service = new RecurringEventService();
                $childEvents = $service->createRecurringEvents($parentEvent, $this->duplicate_participants);

                session()->flash('message', sprintf(
                    'Successfully created recurring event series with %d occurrences.',
                    count($childEvents) + 1
                ));
            } else {
                session()->flash('message', 'Event created successfully!');
            }

            $this->redirect(route('events.index'), navigate: true);
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to create event: ' . $e->getMessage());
        }
    }

    public function with(): array
    {
        return [
            'timezones' => [
                'Asia/Manila' => 'Philippine Standard Time (PST)',
                'Asia/Singapore' => 'Singapore Time (SGT)',
                'Asia/Tokyo' => 'Japan Standard Time (JST)',
                'Asia/Shanghai' => 'China Standard Time (CST)',
                'Asia/Kolkata' => 'India Standard Time (IST)',
                'Europe/London' => 'Greenwich Mean Time (GMT)',
                'Europe/Paris' => 'Central European Time (CET)',
                'America/New_York' => 'Eastern Time (ET)',
                'America/Chicago' => 'Central Time (CT)',
                'America/Denver' => 'Mountain Time (MT)',
                'America/Los_Angeles' => 'Pacific Time (PT)',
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
            margin-top: 6px;
            font-size: 13px;
            color: #64748b;
        }

        .form-error {
            margin-top: 6px;
            font-size: 13px;
            color: #ef4444;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* Button Styles */
        .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
            box-shadow: 0 2px 4px rgba(99, 102, 241, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(99, 102, 241, 0.3);
        }

        .btn-secondary {
            background: #f1f5f9;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .btn-secondary:hover {
            background: #e2e8f0;
            border-color: #cbd5e1;
        }

        /* Preview Card */
        .preview-card {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            border: 1px solid #7dd3fc;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }

        .preview-header {
            font-size: 14px;
            font-weight: 600;
            color: #0369a1;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .preview-dates {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
        }

        .preview-date {
            background: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            color: #334155;
            border: 1px solid #e0f2fe;
        }

        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 1px solid #93c5fd;
            border-radius: 12px;
            padding: 16px;
            margin-top: 24px;
        }

        .info-box-title {
            font-size: 14px;
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 8px;
        }

        .info-box-text {
            font-size: 13px;
            color: #1e40af;
            line-height: 1.6;
        }

        .info-box-list {
            list-style: none;
            padding: 0;
            margin: 8px 0 0 0;
        }

        .info-box-list li {
            font-size: 13px;
            color: #2563eb;
            padding: 4px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box-list li:before {
            content: "→";
            color: #3b82f6;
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
                color: #cbd5e1;
            }

            .preview-card {
                background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
                border-color: #60a5fa;
            }

            .preview-date {
                background: #1e293b;
                color: #e2e8f0;
                border-color: #334155;
            }

            .info-box {
                background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
                border-color: #60a5fa;
            }

            .info-box-title,
            .info-box-text {
                color: #dbeafe;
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

        /* Checkbox styling */
        .modern-checkbox {
            width: 20px;
            height: 20px;
            border-radius: 6px;
            border: 2px solid #e2e8f0;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .modern-checkbox:checked {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            border-color: #6366f1;
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Create Recurring Event
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Schedule single or recurring events with automated email campaigns</p>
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
        <form wire:submit="create">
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
                        <label class="form-label" for="event_date">Start Date *</label>
                        <input
                            wire:model.live="event_date"
                            id="event_date"
                            type="date"
                            class="modern-input"
                            min="{{ now()->addDay()->format('Y-m-d') }}"
                            max="{{ now()->addMonths(6)->format('Y-m-d') }}"
                            required
                        />
                        <div class="form-description">First occurrence of the event</div>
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
                    <label class="form-label" for="meeting_link">Meeting Link</label>
                    <input
                        wire:model="meeting_link"
                        id="meeting_link"
                        type="url"
                        class="modern-input"
                        placeholder="https://zoom.us/j/123456789"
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
                        rows="3"
                        placeholder="Optional event description..."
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

            <!-- Recurrence Settings Section -->
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center">
                        <flux:icon name="arrow-path" class="w-4 h-4 text-white" />
                    </div>
                    Recurrence Settings
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="form-field">
                        <label class="form-label" for="recurrence_pattern">Recurrence Pattern *</label>
                        <select
                            wire:model.live="recurrence_pattern"
                            id="recurrence_pattern"
                            class="modern-select"
                            required
                        >
                            <option value="none">No Recurrence (Single Event)</option>
                            <option value="weekly">Weekly</option>
                            <option value="bi-weekly">Bi-weekly</option>
                            <option value="monthly">Monthly (Same Day of Week)</option>
                        </select>
                        <div class="form-description">How often the event repeats</div>
                        @error('recurrence_pattern')
                            <div class="form-error">
                                <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    @if($recurrence_pattern !== 'none')
                        <div class="form-field">
                            <label class="form-label" for="recurrence_end_date">End Date</label>
                            <input
                                wire:model.live="recurrence_end_date"
                                id="recurrence_end_date"
                                type="date"
                                class="modern-input"
                                min="{{ $event_date }}"
                            />
                            <div class="form-description">Leave empty for 3 months of events</div>
                            @error('recurrence_end_date')
                                <div class="form-error">
                                    <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>
                    @endif
                </div>

                @if($recurrence_pattern !== 'none')
                    <div class="form-field">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input
                                type="checkbox"
                                wire:model="duplicate_participants"
                                class="modern-checkbox"
                            />
                            <span class="form-label" style="margin: 0;">Copy participants to all recurring events</span>
                        </label>
                        <div class="form-description ml-8">When participants register for one event, they'll be registered for all events in the series</div>
                    </div>
                @endif

                <!-- Preview Section -->
                @if($show_preview && count($preview_dates) > 0)
                    <div class="preview-card">
                        <div class="preview-header">
                            <flux:icon name="calendar-days" class="w-5 h-5" />
                            Preview: {{ count($preview_dates) }} events will be created
                        </div>
                        <div class="preview-dates">
                            @foreach(array_slice($preview_dates, 0, 8) as $date)
                                <div class="preview-date">{{ $date }}</div>
                            @endforeach
                            @if(count($preview_dates) > 8)
                                <div class="preview-date">...and {{ count($preview_dates) - 8 }} more</div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            <!-- Email Campaign Info -->
            <div class="info-box">
                <div class="info-box-title">
                    <flux:icon name="envelope" class="w-4 h-4 inline mr-1" />
                    Automated Email Campaigns
                </div>
                <div class="info-box-text">
                    Email campaigns will be automatically created for each participant when they register:
                </div>
                <ul class="info-box-list">
                    <li>Welcome email upon registration</li>
                    <li>Reminder email 1 day before event</li>
                    <li>Follow-up emails based on attendance</li>
                </ul>
            </div>

            <!-- Form Actions -->
            <div class="flex justify-end gap-4 mt-8">
                <button type="button" onclick="window.location.href='/events'" class="btn btn-secondary">
                    Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    @if($recurrence_pattern === 'none')
                        <flux:icon name="plus" class="w-4 h-4" />
                        Create Event
                    @else
                        <flux:icon name="arrow-path" class="w-4 h-4" />
                        Create Recurring Series
                    @endif
                </button>
            </div>
        </form>
    </div>
</div>