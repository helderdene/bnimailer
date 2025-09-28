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
        $this->validate();

        // Date validation is handled by the validation rules

        $service = new EventModificationService();

        $modifications = [];

        // Check what has changed
        if ($this->name !== $this->event->name) {
            $modifications['name'] = $this->name;
        }
        if ($this->event_date !== $this->event->event_date->format('Y-m-d')) {
            $modifications['event_date'] = $this->event_date;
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
            return;
        }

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
                if ($service->modifyEvent($this->event, $modifications, $this->notify_participants)) {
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

<div class="max-w-4xl mx-auto p-6">
    <flux:card>
        <flux:card.header>
            <flux:card.title>Modify Event</flux:card.title>
            <flux:card.description>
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
            </flux:card.description>
        </flux:card.header>

        <flux:card.body>
            @if($event->is_cancelled)
                <flux:banner variant="warning" class="mb-6">
                    <flux:banner.heading>Event Cancelled</flux:banner.heading>
                    <flux:banner.text>
                        This event was cancelled on {{ $event->cancelled_at->format('F j, Y') }}.
                        Reason: {{ $event->cancellation_reason }}
                    </flux:banner.text>
                </flux:banner>
            @endif

            <form wire:submit="save" class="space-y-6">
                {{-- Basic Event Information --}}
                <div class="space-y-4">
                    <flux:field>
                        <flux:label for="name">Event Name</flux:label>
                        <flux:input
                            wire:model="name"
                            id="name"
                            type="text"
                            required
                            :disabled="$event->is_cancelled"
                        />
                        <flux:error name="name" />
                    </flux:field>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <flux:field>
                            <flux:label for="event_date">Event Date</flux:label>
                            <flux:input
                                wire:model="event_date"
                                id="event_date"
                                type="date"
                                required
                                :disabled="$event->is_cancelled"
                            />
                            <flux:error name="event_date" />
                        </flux:field>

                        <flux:field>
                            <flux:label for="event_time">Time</flux:label>
                            <flux:input
                                wire:model="event_time"
                                id="event_time"
                                type="time"
                                required
                                :disabled="$event->is_cancelled"
                            />
                            <flux:error name="event_time" />
                        </flux:field>

                        <flux:field>
                            <flux:label for="timezone">Timezone</flux:label>
                            <flux:select wire:model="timezone" id="timezone" :disabled="$event->is_cancelled">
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
                            </flux:select>
                            <flux:error name="timezone" />
                        </flux:field>
                    </div>

                    <flux:field>
                        <flux:label for="meeting_link">Meeting Link</flux:label>
                        <flux:input
                            wire:model="meeting_link"
                            id="meeting_link"
                            type="url"
                            placeholder="https://zoom.us/j/123456789"
                            :disabled="$event->is_cancelled"
                        />
                        <flux:error name="meeting_link" />
                    </flux:field>

                    <flux:field>
                        <flux:label for="description">Description</flux:label>
                        <flux:textarea
                            wire:model="description"
                            id="description"
                            rows="3"
                            :disabled="$event->is_cancelled"
                        />
                        <flux:error name="description" />
                    </flux:field>
                </div>

                @if(!$event->is_cancelled)
                    {{-- Notification Settings --}}
                    <flux:separator />

                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold">Notification Settings</h3>

                        <flux:field>
                            <flux:checkbox wire:model="notify_participants" id="notify_participants">
                                <flux:label for="notify_participants">
                                    Send email notifications to {{ $event->clients()->count() }} participants
                                </flux:label>
                            </flux:checkbox>
                            <flux:description>
                                Participants will receive an email about the changes
                            </flux:description>
                        </flux:field>

                        @if($event->isParentEvent())
                            <flux:field>
                                <flux:checkbox wire:model="modify_all" id="modify_all">
                                    <flux:label for="modify_all">
                                        Apply changes to all {{ $event->childEvents->count() + 1 }} events in this series
                                    </flux:label>
                                </flux:checkbox>
                                <flux:description>
                                    Changes will be applied to all recurring events
                                </flux:description>
                            </flux:field>
                        @endif
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex justify-between pt-4">
                        <flux:button
                            type="button"
                            variant="danger"
                            wire:click="confirmCancel"
                        >
                            Cancel Event
                        </flux:button>

                        <div class="flex gap-3">
                            <flux:button
                                type="button"
                                variant="ghost"
                                href="{{ route('events.show', $event) }}"
                                wire:navigate
                            >
                                Back
                            </flux:button>
                            <flux:button type="submit" variant="primary">
                                Save Changes
                            </flux:button>
                        </div>
                    </div>
                @else
                    <div class="flex justify-end pt-4">
                        <flux:button
                            type="button"
                            variant="ghost"
                            href="{{ route('events.show', $event) }}"
                            wire:navigate
                        >
                            Back to Event
                        </flux:button>
                    </div>
                @endif
            </form>
        </flux:card.body>
    </flux:card>

    {{-- Cancel Event Modal --}}
    <flux:modal name="cancel-event" :show="$show_cancel_modal" wire:model="show_cancel_modal">
        <flux:modal.header>
            <flux:modal.title>Cancel Event</flux:modal.title>
            <flux:modal.description>
                This action cannot be undone. Participants will be notified.
            </flux:modal.description>
        </flux:modal.header>

        <flux:modal.body>
            <div class="space-y-4">
                <flux:field>
                    <flux:label for="cancellation_reason">Cancellation Reason</flux:label>
                    <flux:textarea
                        wire:model="cancellation_reason"
                        id="cancellation_reason"
                        rows="3"
                        placeholder="Please provide a reason for cancellation..."
                        required
                    />
                    <flux:error name="cancellation_reason" />
                </flux:field>

                @if($event->clients()->count() > 0)
                    <flux:banner variant="info">
                        <flux:banner.text>
                            {{ $event->clients()->count() }} participants will be notified of this cancellation.
                        </flux:banner.text>
                    </flux:banner>
                @endif
            </div>
        </flux:modal.body>

        <flux:modal.footer>
            <flux:button type="button" variant="ghost" wire:click="closeModal">
                Keep Event
            </flux:button>
            <flux:button type="button" variant="danger" wire:click="cancelEvent">
                Cancel Event
            </flux:button>
        </flux:modal.footer>
    </flux:modal>
</div>