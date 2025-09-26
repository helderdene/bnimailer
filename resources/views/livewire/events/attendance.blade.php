<?php

use App\Models\Event;
use App\Models\Client;
use Livewire\Volt\Component;
use Illuminate\Support\Collection;

new class extends Component {
    public ?Event $selectedEvent = null;
    public Collection $clients;
    public array $attendeeIds = [];
    public string $search = '';
    public bool $selectAll = false;
    public bool $showConfirmation = false;

    public function mount(): void
    {
        $this->clients = collect();
    }

    public function with(): array
    {
        $events = Event::active()
            ->where('attendance_updated', false)
            ->where('event_date', '<=', now())
            ->orderBy('event_date', 'desc')
            ->get();

        return [
            'events' => $events,
        ];
    }

    public function selectEvent(int $eventId): void
    {
        $this->selectedEvent = Event::find($eventId);

        if ($this->selectedEvent) {
            $this->loadClients();
            $this->attendeeIds = [];
            $this->selectAll = false;
        }
    }

    protected function loadClients(): void
    {
        if (!$this->selectedEvent) {
            $this->clients = collect();
            return;
        }

        $query = $this->selectedEvent->clients();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        $this->clients = $query->orderBy('name')->get();
    }

    public function updatedSearch(): void
    {
        $this->loadClients();
        $this->selectAll = false;
    }

    public function updatedSelectAll(): void
    {
        if ($this->selectAll) {
            $this->attendeeIds = $this->clients->pluck('id')->toArray();
        } else {
            $this->attendeeIds = [];
        }
    }

    public function toggleAttendee(int $clientId): void
    {
        if (in_array($clientId, $this->attendeeIds)) {
            $this->attendeeIds = array_filter($this->attendeeIds, fn($id) => $id !== $clientId);
        } else {
            $this->attendeeIds[] = $clientId;
        }

        $this->selectAll = count($this->attendeeIds) === $this->clients->count();
    }

    public function confirmAttendance(): void
    {
        if (!$this->selectedEvent) {
            return;
        }

        $this->showConfirmation = true;
    }

    public function recordAttendance(): void
    {
        if (!$this->selectedEvent) {
            session()->flash('error', 'Please select an event first.');
            return;
        }

        if ($this->selectedEvent->attendance_updated) {
            session()->flash('error', 'Attendance has already been recorded for this event.');
            return;
        }

        try {
            // Record attendance via API service
            $response = app(\App\Http\Controllers\Api\EventAttendanceController::class)
                ->recordAttendance(
                    request()->merge(['attendees' => $this->attendeeIds]),
                    $this->selectedEvent
                );

            $data = json_decode($response->getContent(), true);

            session()->flash('success', sprintf(
                'Attendance recorded successfully! %d attended, %d absent. Emails queued: %d thank you, %d missed event.',
                $data['attended_count'],
                $data['absent_count'],
                $data['emails_queued']['thank_you'],
                $data['emails_queued']['missed_event']
            ));

            // Reset state
            $this->selectedEvent = null;
            $this->clients = collect();
            $this->attendeeIds = [];
            $this->selectAll = false;
            $this->showConfirmation = false;
            $this->search = '';

        } catch (\Exception $e) {
            session()->flash('error', 'Failed to record attendance: ' . $e->getMessage());
        }
    }

    public function cancelConfirmation(): void
    {
        $this->showConfirmation = false;
    }

    public function markAllPresent(): void
    {
        $this->attendeeIds = $this->clients->pluck('id')->toArray();
        $this->selectAll = true;
    }

    public function markAllAbsent(): void
    {
        $this->attendeeIds = [];
        $this->selectAll = false;
    }
}; ?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold">Record Event Attendance</h1>
        <p class="text-gray-600 mt-1">Mark attendance and trigger conditional emails</p>
    </div>

    @if (session('success'))
        <div class="p-4 mb-4 text-green-800 bg-green-100 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="p-4 mb-4 text-red-800 bg-red-100 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    <!-- Event Selection -->
    @if (!$selectedEvent)
        <flux:card>
            <div class="p-6">
                <h2 class="text-lg font-semibold mb-4">Select Event</h2>

                @if($events->isEmpty())
                    <div class="text-center py-8 text-gray-500">
                        <p>No events pending attendance recording.</p>
                        <p class="text-sm mt-2">Events must have occurred and not yet have attendance recorded.</p>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($events as $event)
                            <flux:card class="cursor-pointer hover:shadow-lg transition-shadow" wire:click="selectEvent({{ $event->id }})">
                                <div class="p-4">
                                    <h3 class="font-semibold">{{ $event->name }}</h3>
                                    <p class="text-sm text-gray-600 mt-1">{{ $event->event_date->format('F d, Y') }}</p>
                                    <div class="mt-3 flex justify-between text-sm">
                                        <span>{{ $event->clients()->count() }} registered</span>
                                        <flux:badge variant="warning">Pending Attendance</flux:badge>
                                    </div>
                                </div>
                            </flux:card>
                        @endforeach
                    </div>
                @endif
            </div>
        </flux:card>
    @else
        <!-- Selected Event Info -->
        <flux:card>
            <div class="p-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h2 class="text-lg font-semibold">{{ $selectedEvent->name }}</h2>
                        <p class="text-gray-600">{{ $selectedEvent->event_date->format('F d, Y') }}</p>
                        <div class="mt-2 space-x-4 text-sm">
                            <span>Total Registered: <strong>{{ $this->clients->count() }}</strong></span>
                            <span class="text-green-600">Attended: <strong>{{ count($attendeeIds) }}</strong></span>
                            <span class="text-red-600">Absent: <strong>{{ $this->clients->count() - count($attendeeIds) }}</strong></span>
                        </div>
                    </div>
                    <flux:button
                        variant="secondary"
                        wire:click="selectEvent(null)"
                    >
                        Change Event
                    </flux:button>
                </div>
            </div>
        </flux:card>

        <!-- Client Search and Actions -->
        <flux:card>
            <div class="p-6 space-y-4">
                <div class="flex gap-4">
                    <div class="flex-1">
                        <flux:input
                            wire:model.live.debounce.300ms="search"
                            placeholder="Search by name or email..."
                            icon="magnifying-glass"
                        />
                    </div>
                    <flux:button variant="success" wire:click="markAllPresent">
                        Mark All Present
                    </flux:button>
                    <flux:button variant="danger" wire:click="markAllAbsent">
                        Mark All Absent
                    </flux:button>
                </div>

                <!-- Select All Checkbox -->
                <div class="flex items-center">
                    <flux:checkbox
                        wire:model.live="selectAll"
                        label="Select all {{ $this->clients->count() }} participants"
                    />
                </div>
            </div>
        </flux:card>

        <!-- Client List -->
        <flux:card>
            <div class="divide-y">
                @forelse($clients as $client)
                    <div class="p-4 hover:bg-gray-50">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <flux:checkbox
                                    wire:model="attendeeIds"
                                    value="{{ $client->id }}"
                                    wire:change="toggleAttendee({{ $client->id }})"
                                />
                                <div>
                                    <p class="font-medium">{{ $client->name }}</p>
                                    <p class="text-sm text-gray-600">{{ $client->email }}</p>
                                    @if($client->company)
                                        <p class="text-xs text-gray-500">{{ $client->company }}</p>
                                    @endif
                                </div>
                            </div>
                            <div>
                                @if(in_array($client->id, $attendeeIds))
                                    <flux:badge variant="success">Attended</flux:badge>
                                @else
                                    <flux:badge variant="danger">Absent</flux:badge>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-gray-500">
                        No participants found
                    </div>
                @endforelse
            </div>
        </flux:card>

        <!-- Submit Button -->
        <div class="flex justify-end space-x-4">
            <flux:button
                variant="secondary"
                wire:click="selectEvent(null)"
            >
                Cancel
            </flux:button>
            <flux:button
                variant="primary"
                wire:click="confirmAttendance"
            >
                Record Attendance ({{ count($attendeeIds) }} / {{ $this->clients->count() }})
            </flux:button>
        </div>
    @endif

    <!-- Confirmation Modal -->
    @if($showConfirmation)
        <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
            <flux:card class="max-w-md w-full mx-4">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4">Confirm Attendance Recording</h3>

                    <div class="space-y-2 mb-6">
                        <p>You are about to record attendance for <strong>{{ $selectedEvent->name }}</strong>:</p>
                        <ul class="list-disc list-inside space-y-1 text-sm">
                            <li class="text-green-600">{{ count($attendeeIds) }} participants attended</li>
                            <li class="text-red-600">{{ $this->clients->count() - count($attendeeIds) }} participants were absent</li>
                        </ul>
                        <p class="text-sm text-gray-600 mt-4">
                            This will trigger automated emails:
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                            <li>Thank you emails to attendees</li>
                            <li>Missed event emails to absentees</li>
                        </ul>
                        <p class="text-sm font-semibold text-orange-600 mt-4">
                            This action cannot be undone.
                        </p>
                    </div>

                    <div class="flex justify-end space-x-4">
                        <flux:button
                            variant="secondary"
                            wire:click="cancelConfirmation"
                        >
                            Cancel
                        </flux:button>
                        <flux:button
                            variant="primary"
                            wire:click="recordAttendance"
                            wire:loading.attr="disabled"
                        >
                            <span wire:loading.remove>Confirm & Send Emails</span>
                            <span wire:loading>Processing...</span>
                        </flux:button>
                    </div>
                </div>
            </flux:card>
        </div>
    @endif
</div>