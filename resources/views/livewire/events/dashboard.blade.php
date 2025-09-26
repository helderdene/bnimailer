<?php

use App\Models\Event;
use App\Services\EventService;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Volt\Component;

new class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $search = '';

    public bool $showStats = true;

    public function updateStatus(int $eventId, string $newStatus)
    {
        $event = Event::findOrFail($eventId);
        $event->updateStatus($newStatus);

        $this->dispatch('event-status-updated', eventId: $eventId);
    }

    public function with(EventService $service): array
    {
        // Get events query
        $query = Event::query()
            ->withCount('clients')
            ->with(['emailJobs' => function ($q) {
                $q->selectRaw('event_id, status, count(*) as count')
                  ->groupBy('event_id', 'status');
            }]);

        // Apply status filter
        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        // Apply search
        if ($this->search) {
            $query->where('name', 'like', "%{$this->search}%");
        }

        // Get stats
        $stats = [
            'total' => Event::count(),
            'active' => Event::where('status', 'active')->count(),
            'upcoming' => Event::upcoming()->count(),
            'past' => Event::past()->count(),
        ];

        return [
            'events' => $query->orderBy('event_date', 'desc')->paginate(10),
            'stats' => $stats,
            'upcomingEvents' => $service->getUpcomingEvents(5),
        ];
    }
}; ?>

<div>
    <!-- Stats Cards -->
    @if($showStats)
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <flux:card>
                <flux:card.body>
                    <div class="text-2xl font-bold">{{ $stats['total'] }}</div>
                    <div class="text-sm text-zinc-500">Total Events</div>
                </flux:card.body>
            </flux:card>

            <flux:card>
                <flux:card.body>
                    <div class="text-2xl font-bold text-green-600">{{ $stats['active'] }}</div>
                    <div class="text-sm text-zinc-500">Active Events</div>
                </flux:card.body>
            </flux:card>

            <flux:card>
                <flux:card.body>
                    <div class="text-2xl font-bold text-blue-600">{{ $stats['upcoming'] }}</div>
                    <div class="text-sm text-zinc-500">Upcoming</div>
                </flux:card.body>
            </flux:card>

            <flux:card>
                <flux:card.body>
                    <div class="text-2xl font-bold text-zinc-400">{{ $stats['past'] }}</div>
                    <div class="text-sm text-zinc-500">Past Events</div>
                </flux:card.body>
            </flux:card>
        </div>
    @endif

    <!-- Main Events Table -->
    <flux:card>
        <flux:card.header>
            <div class="flex items-center justify-between">
                <flux:card.title>Event Dashboard</flux:card.title>
                <flux:button variant="primary" wire:navigate href="/events/create">
                    <flux:icon.plus class="w-4 h-4 mr-2" />
                    Create Event
                </flux:button>
            </div>
        </flux:card.header>

        <flux:card.body>
            <!-- Filters -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    type="text"
                    placeholder="Search events..."
                    class="md:col-span-2"
                />
                <flux:select wire:model.live="status">
                    <option value="all">All Status</option>
                    <option value="active">Active</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="completed">Completed</option>
                </flux:select>
            </div>

            <!-- Events Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Event
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Date & Time
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Registration
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Email Status
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Status
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Attendance
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach($events as $event)
                            <tr wire:key="event-{{ $event->id }}">
                                <td class="px-3 py-4">
                                    <div class="text-sm font-medium">{{ $event->name }}</div>
                                    @if($event->max_participants)
                                        <div class="text-xs text-zinc-500">Max: {{ $event->max_participants }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    <div>{{ $event->event_date->format('M j, Y') }}</div>
                                    <div class="text-xs text-zinc-500">
                                        {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
                                    </div>
                                </td>
                                <td class="px-3 py-4">
                                    <div class="text-sm">
                                        {{ $event->clients_count }}
                                        @if($event->max_participants)
                                            / {{ $event->max_participants }}
                                        @endif
                                        registered
                                    </div>
                                    @if($event->max_participants && $event->clients_count >= $event->max_participants)
                                        <span class="text-xs text-red-600">Full</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    @php
                                        $emailStats = $event->emailJobs->groupBy('status')->map->sum('count');
                                    @endphp
                                    <div class="space-y-1">
                                        @if($emailStats->get('sent', 0) > 0)
                                            <div class="text-xs">
                                                <span class="text-green-600">{{ $emailStats->get('sent', 0) }} sent</span>
                                            </div>
                                        @endif
                                        @if($emailStats->get('pending', 0) > 0)
                                            <div class="text-xs">
                                                <span class="text-zinc-500">{{ $emailStats->get('pending', 0) }} pending</span>
                                            </div>
                                        @endif
                                        @if($emailStats->get('failed', 0) > 0)
                                            <div class="text-xs">
                                                <span class="text-red-600">{{ $emailStats->get('failed', 0) }} failed</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-4">
                                    <flux:select
                                        wire:change="updateStatus({{ $event->id }}, $event.target.value)"
                                        class="text-sm"
                                    >
                                        <option value="active" @selected($event->status === 'active')>
                                            Active
                                        </option>
                                        <option value="cancelled" @selected($event->status === 'cancelled')>
                                            Cancelled
                                        </option>
                                        <option value="completed" @selected($event->status === 'completed')>
                                            Completed
                                        </option>
                                    </flux:select>
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    @if($event->attendance_updated)
                                        <span class="text-green-600">✓ Updated</span>
                                    @else
                                        <span class="text-zinc-400">Pending</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    <div class="flex gap-2">
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            wire:navigate
                                            href="/events/{{ $event->id }}/participants"
                                        >
                                            Participants
                                        </flux:button>
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            wire:navigate
                                            href="/events/{{ $event->id }}/register"
                                        >
                                            Register
                                        </flux:button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $events->links() }}
            </div>
        </flux:card.body>
    </flux:card>

    <!-- Upcoming Events -->
    @if(count($upcomingEvents) > 0)
        <flux:card class="mt-6">
            <flux:card.header>
                <flux:card.title>Next 5 Upcoming Events</flux:card.title>
            </flux:card.header>
            <flux:card.body>
                <div class="space-y-3">
                    @foreach($upcomingEvents as $upcoming)
                        <div class="flex items-center justify-between p-3 bg-zinc-50 dark:bg-zinc-800 rounded">
                            <div>
                                <div class="font-medium">{{ $upcoming->name }}</div>
                                <div class="text-sm text-zinc-500">
                                    {{ $upcoming->event_date->format('M j, Y') }}
                                    - {{ $upcoming->clients_count }} registered
                                </div>
                            </div>
                            <flux:button
                                size="sm"
                                variant="secondary"
                                wire:navigate
                                href="/events/{{ $upcoming->id }}"
                            >
                                View
                            </flux:button>
                        </div>
                    @endforeach
                </div>
            </flux:card.body>
        </flux:card>
    @endif
</div>