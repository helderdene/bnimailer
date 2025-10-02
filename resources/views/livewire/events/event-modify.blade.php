<?php

use App\Models\Event;
use App\Services\EventModificationService;
use App\Services\RecurringEventService;
use Carbon\Carbon;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new class extends Component {
    public Event $event;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|date')]
    public string $event_date = '';

    #[Validate('required|date_format:H:i')]
    public string $event_time = '';

    #[Validate('required|string')]
    public string $timezone = '';

    #[Validate('nullable|url|max:500')]
    public string $meeting_link = '';

    #[Validate('nullable|string|max:1000')]
    public string $description = '';

    public bool $notify_participants = true;
    public bool $modify_all = false;
    public bool $show_cancel_modal = false;
    public string $cancellation_reason = '';

    public function mount(Event $event): void
    {
        $this->event = $event;
        $this->name = $event->name;
        $this->event_date = $event->event_date->format('Y-m-d');
        $this->event_time = Carbon::parse($event->event_time)->format('H:i');
        $this->timezone = $event->timezone;
        $this->meeting_link = $event->meeting_link ?? '';
        $this->description = $event->description ?? '';
    }

    public function save(): void
    {
        \Log::info('Save method called for event ' . $this->event->id);

        try {
            $this->validate();
            \Log::info('Validation passed');
        } catch (\Exception $e) {
            \Log::error('Validation failed: ' . $e->getMessage());
            throw $e;
        }

        // Date validation is handled by the validation rules

        $service = new EventModificationService();

        $modifications = [];

        // Check what has changed
        \Log::info('Checking modifications', [
            'new_date' => $this->event_date,
            'old_date' => $this->event->event_date->format('Y-m-d')
        ]);

        if ($this->name !== $this->event->name) {
            $modifications['name'] = $this->name;
        }
        if ($this->event_date !== $this->event->event_date->format('Y-m-d')) {
            $modifications['event_date'] = $this->event_date;
            \Log::info('Date modification detected', ['new' => $this->event_date]);
        }
        if ($this->event_time !== Carbon::parse($this->event->event_time)->format('H:i')) {
            $modifications['event_time'] = $this->event_time . ':00';
        }
        if ($this->timezone !== $this->event->timezone) {
            $modifications['timezone'] = $this->timezone;
        }
        if ($this->meeting_link !== ($this->event->meeting_link ?? '')) {
            $modifications['meeting_link'] = $this->meeting_link;
        }
        if ($this->description !== ($this->event->description ?? '')) {
            $modifications['description'] = $this->description;
        }

        if (empty($modifications)) {
            session()->flash('message', 'No changes detected.');
            \Log::info('No changes detected, returning');
            return;
        }

        \Log::info('Modifications to apply', ['modifications' => $modifications]);

        try {
            if ($this->modify_all && $this->event->isParentEvent()) {
                // Modify all recurring events
                $recurringService = new RecurringEventService();
                $result = $recurringService->bulkModifyRecurringEvents($this->event, $modifications);

                session()->flash('message', sprintf(
                    'Successfully modified %d events in the series.',
                    $result['modified']
                ));
            } else {
                // Modify single event
                \Log::info('Calling modifyEvent service', ['event_id' => $this->event->id]);
                $result = $service->modifyEvent($this->event, $modifications, $this->notify_participants);
                \Log::info('Service result', ['result' => $result]);

                if ($result) {
                    session()->flash('message', 'Event updated successfully!');

                    if ($this->notify_participants && $this->event->clients()->exists()) {
                        session()->flash('message', 'Event updated and participants notified!');
                    }
                } else {
                    session()->flash('error', 'Failed to update event. Please check the form for errors.');
                }
            }

            $this->redirect(route('events.show', $this->event), navigate: true);
        } catch (\Exception $e) {
            \Log::error('Exception in save method', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            session()->flash('error', 'Failed to update event: ' . $e->getMessage());
        }
    }

    public function confirmCancel(): void
    {
        $this->show_cancel_modal = true;
    }

    public function cancelEvent(): void
    {
        $this->validate([
            'cancellation_reason' => 'required|string|min:5|max:500',
        ]);

        $service = new EventModificationService();

        try {
            if ($service->cancelEvent($this->event, $this->cancellation_reason, $this->notify_participants)) {
                session()->flash('message', 'Event cancelled successfully!');

                if ($this->notify_participants && $this->event->clients()->exists()) {
                    session()->flash('message', 'Event cancelled and participants notified!');
                }

                $this->redirect(route('events.index'), navigate: true);
            } else {
                session()->flash('error', 'This event has already been cancelled.');
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to cancel event: ' . $e->getMessage());
        }
    }

    public function closeModal(): void
    {
        $this->show_cancel_modal = false;
        $this->cancellation_reason = '';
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
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07), 0 10px 15px -3px rgba(0, 0, 0, 0.05);
            padding: 32px;
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .modern-card:hover {
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1), 0 20px 25px -5px rgba(0, 0, 0, 0.08);
        }

        /* Input Styles */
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

        .btn-danger {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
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
            box-shadow: 0 4px 6px rgba(220, 38, 38, 0.2);
        }

        .btn-danger:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 12px rgba(220, 38, 38, 0.3);
        }

        /* Checkbox Styles */
        .modern-checkbox {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 16px;
        }

        .modern-checkbox input[type="checkbox"] {
            width: 20px;
            height: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modern-checkbox input[type="checkbox"]:checked {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            border-color: #6366f1;
        }

        /* Warning Banner */
        .warning-banner {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #fecaca;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 24px;
        }

        .warning-banner-title {
            font-size: 14px;
            font-weight: 600;
            color: #991b1b;
            margin-bottom: 4px;
        }

        .warning-banner-text {
            font-size: 13px;
            color: #b91c1c;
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

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        .animate-slide-up {
            animation: slideUp 0.5s ease forwards;
        }

        .animate-fade-in {
            animation: fadeIn 0.3s ease forwards;
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Modify Event
                </h1>
                <p class="text-gray-500 mt-1 text-sm">
                    Update event details or cancel the event
                    @if($event->isParentEvent())
                        <span class="text-blue-600 font-semibold">
                            (Recurring Event - {{ $event->childEvents->count() + 1 }} occurrences)
                        </span>
                    @elseif($event->isChildEvent())
                        <span class="text-gray-600">
                            (Part of a recurring series)
                        </span>
                    @endif
                </p>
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
        @if($event->is_cancelled)
            <div class="warning-banner">
                <div class="warning-banner-title">Event Cancelled</div>
                <div class="warning-banner-text">
                    This event was cancelled on {{ $event->cancelled_at->format('F j, Y') }}.
                    Reason: {{ $event->cancellation_reason }}
                </div>
            </div>
        @endif

        <form wire:submit.prevent="save">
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
                        required
                        @if($event->is_cancelled) disabled @endif
                    />
                    @error('name')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="form-field">
                        <label class="form-label" for="event_date">Event Date *</label>
                        <input
                            wire:model="event_date"
                            id="event_date"
                            type="date"
                            class="modern-input"
                            required
                            @if($event->is_cancelled) disabled @endif
                        />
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
                            @if($event->is_cancelled) disabled @endif
                        />
                        @error('event_time')
                            <div class="form-error">
                                <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label class="form-label" for="timezone">Timezone *</label>
                        <select
                            wire:model="timezone"
                            id="timezone"
                            class="modern-select"
                            required
                            @if($event->is_cancelled) disabled @endif
                        >
                            <option value="Asia/Manila">Philippine Standard Time (PST)</option>
                            <option value="Asia/Singapore">Singapore Time (SGT)</option>
                            <option value="Asia/Tokyo">Japan Standard Time (JST)</option>
                            <option value="Asia/Shanghai">China Standard Time (CST)</option>
                            <option value="Asia/Kolkata">India Standard Time (IST)</option>
                            <option value="Europe/London">Greenwich Mean Time (GMT)</option>
                            <option value="Europe/Paris">Central European Time (CET)</option>
                            <option value="America/New_York">Eastern Time (ET)</option>
                            <option value="America/Chicago">Central Time (CT)</option>
                            <option value="America/Denver">Mountain Time (MT)</option>
                            <option value="America/Los_Angeles">Pacific Time (PT)</option>
                        </select>
                        @error('timezone')
                            <div class="form-error">
                                <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                {{ $message }}
                            </div>
                        @enderror
                    </div>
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
                        @if($event->is_cancelled) disabled @endif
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
                        @if($event->is_cancelled) disabled @endif
                    ></textarea>
                    @error('description')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>
            </div>

            @if(!$event->is_cancelled)
                <!-- Notification Settings Section -->
                <div class="mb-8">
                    <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-500 flex items-center justify-center">
                            <flux:icon name="envelope" class="w-4 h-4 text-white" />
                        </div>
                        Notification Settings
                    </h2>

                    <div class="modern-checkbox">
                        <input
                            wire:model="notify_participants"
                            id="notify_participants"
                            type="checkbox"
                        />
                        <div>
                            <label for="notify_participants" class="font-medium text-gray-900 cursor-pointer">
                                Send email notifications to {{ $event->clients()->count() }} participants
                            </label>
                            <div class="form-description">
                                Participants will receive an email about the changes
                            </div>
                        </div>
                    </div>

                    @if($event->isParentEvent())
                        <div class="modern-checkbox mt-4">
                            <input
                                wire:model="modify_all"
                                id="modify_all"
                                type="checkbox"
                            />
                            <div>
                                <label for="modify_all" class="font-medium text-gray-900 cursor-pointer">
                                    Apply changes to all {{ $event->childEvents->count() + 1 }} events in this series
                                </label>
                                <div class="form-description">
                                    Changes will be applied to all recurring events
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-between pt-6 border-t border-gray-200">
                    <button
                        type="button"
                        wire:click="confirmCancel"
                        class="btn-danger"
                    >
                        <flux:icon name="x-mark" class="w-4 h-4" />
                        Cancel Event
                    </button>

                    <div class="flex gap-3">
                        <button
                            type="button"
                            onclick="window.location.href='{{ route('events.show', $event) }}'"
                            class="btn-secondary"
                        >
                            Back
                        </button>
                        <button type="submit" class="btn-primary">
                            <flux:icon name="check" class="w-4 h-4" />
                            Save Changes
                        </button>
                    </div>
                </div>
            @else
                <div class="flex justify-end pt-6 border-t border-gray-200">
                    <button
                        type="button"
                        onclick="window.location.href='{{ route('events.show', $event) }}'"
                        class="btn-secondary"
                    >
                        Back to Event
                    </button>
                </div>
            @endif
        </form>
    </div>

    <!-- Cancel Event Modal -->
    @if($show_cancel_modal)
        <div class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center animate-fade-in">
            <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4 animate-slide-up">
                <h3 class="text-lg font-semibold mb-2">Cancel Event</h3>
                <p class="text-sm text-gray-600 mb-4">This action cannot be undone. Participants will be notified.</p>

                <div class="form-field">
                    <label class="form-label" for="cancellation_reason">Cancellation Reason *</label>
                    <textarea
                        wire:model="cancellation_reason"
                        id="cancellation_reason"
                        class="modern-textarea"
                        placeholder="Please provide a reason for cancellation..."
                        required
                    ></textarea>
                    @error('cancellation_reason')
                        <div class="form-error">
                            <flux:icon name="exclamation-circle" class="w-4 h-4" />
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                @if($event->clients()->count() > 0)
                    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mt-4">
                        <p class="text-sm text-blue-800">
                            <flux:icon name="information-circle" class="w-4 h-4 inline mr-1" />
                            {{ $event->clients()->count() }} participants will be notified of this cancellation.
                        </p>
                    </div>
                @endif

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" wire:click="closeModal" class="btn-secondary">
                        Keep Event
                    </button>
                    <button type="button" wire:click="cancelEvent" class="btn-danger">
                        <flux:icon name="x-mark" class="w-4 h-4" />
                        Cancel Event
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>