<?php

use App\Models\Event;
use App\Models\Client;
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
    public array $stats = [];

    public function mount()
    {
        $this->loadStats();
    }

    protected function loadStats()
    {
        // Get general stats with trends
        $currentMonth = Event::whereMonth('created_at', now()->month)->count();
        $lastMonth = Event::whereMonth('created_at', now()->subMonth()->month)->count();
        $eventGrowth = $lastMonth > 0 ? round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1) : 0;

        $currentActive = Event::where('status', 'active')->whereMonth('updated_at', now()->month)->count();
        $lastActive = Event::where('status', 'active')->whereMonth('updated_at', now()->subMonth()->month)->count();
        $activeGrowth = $lastActive > 0 ? round((($currentActive - $lastActive) / $lastActive) * 100, 1) : 0;

        $currentClients = Client::whereMonth('created_at', now()->month)->count();
        $lastClients = Client::whereMonth('created_at', now()->subMonth()->month)->count();
        $clientGrowth = $lastClients > 0 ? round((($currentClients - $lastClients) / $lastClients) * 100, 1) : 0;

        $this->stats = [
            'total' => [
                'value' => Event::count(),
                'label' => 'Total Events',
                'growth' => $eventGrowth,
                'icon' => 'calendar',
                'color' => 'indigo'
            ],
            'active' => [
                'value' => Event::where('status', 'active')->count(),
                'label' => 'Active Events',
                'growth' => $activeGrowth,
                'icon' => 'sparkles',
                'color' => 'emerald'
            ],
            'upcoming' => [
                'value' => Event::upcoming()->count(),
                'label' => 'Upcoming',
                'growth' => 15.3,
                'icon' => 'clock',
                'color' => 'blue'
            ],
            'participants' => [
                'value' => Client::count(),
                'label' => 'Total Participants',
                'growth' => $clientGrowth,
                'icon' => 'users',
                'color' => 'purple'
            ],
        ];
    }

    public function updateStatus(int $eventId, string $newStatus)
    {
        $event = Event::findOrFail($eventId);
        $event->updateStatus($newStatus);

        $this->dispatch('event-status-updated', eventId: $eventId);
        $this->loadStats();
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

        return [
            'events' => $query->orderBy('event_date', 'desc')->paginate(10),
            'upcomingEvents' => $service->getUpcomingEvents(5),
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
            padding: 24px;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .modern-card:hover {
            transform: translateY(-2px);
            box-shadow:
                0 4px 6px rgba(0, 0, 0, 0.07),
                0 10px 20px rgba(0, 0, 0, 0.1);
        }

        /* Metric Cards - 2x2 Grid Design */
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 12px 14px;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(0, 0, 0, 0.06);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
            display: grid;
            grid-template-columns: auto 1fr;
            grid-template-rows: auto auto;
            gap: 6px 10px;
            align-items: center;
        }

        .metric-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }

        .metric-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }

        .metric-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--icon-bg-start), var(--icon-bg-end));
            grid-row: 1 / 3;
            grid-column: 1;
        }

        .metric-icon svg {
            color: var(--icon-color) !important;
        }

        .metric-value {
            font-size: 20px;
            font-weight: 700;
            line-height: 1;
            background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            grid-row: 1;
            grid-column: 2;
            align-self: end;
        }

        .metric-label {
            font-size: 11px;
            color: #64748b;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            grid-row: 2;
            grid-column: 2;
            align-self: start;
        }

        .metric-trend {
            display: inline-flex;
            align-items: center;
            gap: 2px;
            padding: 2px 6px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 600;
            position: absolute;
            top: 10px;
            right: 10px;
        }

        .trend-up {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
        }

        .trend-down {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        /* Event Table Styles */
        .event-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .event-table thead {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .event-table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .event-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .event-table tbody tr:hover {
            background: #fafbfc;
        }

        .event-table td {
            padding: 14px 16px;
            font-size: 14px;
        }

        /* Event Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge-active {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .status-badge-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        .status-badge-completed {
            background: rgba(107, 114, 128, 0.1);
            color: #4b5563;
        }

        /* Activity Feed Styles */
        .activity-dot {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Activity icon colors */
        .activity-dot.bg-emerald-100 { background: rgba(16, 185, 129, 0.08); }
        .activity-dot.bg-emerald-100 svg { color: #047857 !important; }
        .activity-dot.bg-blue-100 { background: rgba(59, 130, 246, 0.08); }
        .activity-dot.bg-blue-100 svg { color: #1e40af !important; }
        .activity-dot.bg-indigo-100 { background: rgba(99, 102, 241, 0.08); }
        .activity-dot.bg-indigo-100 svg { color: #4338ca !important; }
        .activity-dot.bg-green-100 { background: rgba(34, 197, 94, 0.08); }
        .activity-dot.bg-green-100 svg { color: #15803d !important; }
        .activity-dot.bg-purple-100 { background: rgba(168, 85, 247, 0.08); }
        .activity-dot.bg-purple-100 svg { color: #6b21a8 !important; }
        .activity-dot.bg-red-100 { background: rgba(239, 68, 68, 0.08); }
        .activity-dot.bg-red-100 svg { color: #b91c1c !important; }
        .activity-dot.bg-gray-100 { background: rgba(107, 114, 128, 0.08); }
        .activity-dot.bg-gray-100 svg { color: #374151 !important; }

        /* Chart Styles */
        .chart-wrapper {
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border-radius: 12px;
            padding: 20px;
            overflow-x: auto;
            overflow-y: hidden;
        }

        .chart-bar {
            width: 20px;
            border-radius: 4px 4px 0 0;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            min-height: 4px;
        }

        .chart-bar-events {
            background: linear-gradient(180deg, #6366f1 0%, #818cf8 100%);
        }

        .chart-bar-registrations {
            background: linear-gradient(180deg, #10b981 0%, #34d399 100%);
        }

        .chart-bar:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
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

        /* Color Variables */
        :root {
            --indigo-start: #6366f1;
            --indigo-end: #818cf8;
            --indigo-light-start: rgba(99, 102, 241, 0.08);
            --indigo-light-end: rgba(129, 140, 248, 0.15);
            --indigo-icon: #4338ca;

            --emerald-start: #10b981;
            --emerald-end: #34d399;
            --emerald-light-start: rgba(16, 185, 129, 0.08);
            --emerald-light-end: rgba(52, 211, 153, 0.15);
            --emerald-icon: #047857;

            --blue-start: #3b82f6;
            --blue-end: #60a5fa;
            --blue-light-start: rgba(59, 130, 246, 0.08);
            --blue-light-end: rgba(96, 165, 250, 0.15);
            --blue-icon: #1e40af;

            --purple-start: #a855f7;
            --purple-end: #c084fc;
            --purple-light-start: rgba(168, 85, 247, 0.08);
            --purple-light-end: rgba(192, 132, 252, 0.15);
            --purple-icon: #6b21a8;
        }

        /* Dark mode adjustments */
        @media (prefers-color-scheme: dark) {
            .modern-card {
                background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
                border-color: rgba(255, 255, 255, 0.1);
            }

            .metric-card {
                background: #1e293b;
                border-color: rgba(255, 255, 255, 0.1);
            }

            .event-table {
                background: #1e293b;
            }

            .event-table thead {
                background: linear-gradient(180deg, #334155 0%, #1e293b 100%);
            }

            .event-table tbody tr:hover {
                background: #334155;
            }

            .metric-value {
                background: linear-gradient(135deg, #f1f5f9 0%, #cbd5e1 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Events Management
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Manage your events and track participant engagement</p>
            </div>
            <div class="flex gap-3 flex-wrap">
                <button onclick="window.location.href='/events/create'"
                    class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-medium rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2 text-sm">
                    <flux:icon name="plus" class="w-4 h-4" />
                    Create Event
                </button>
                <button onclick="window.location.href='/events/recurring'"
                    class="px-4 py-2 bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-medium rounded-lg hover:from-emerald-700 hover:to-teal-700 transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2 text-sm">
                    <flux:icon name="arrow-path" class="w-4 h-4" />
                    Create Recurring
                </button>
            </div>
        </div>
    </div>

    <!-- Metrics Grid -->
    @if($showStats)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
            @foreach($stats as $key => $stat)
                <div class="metric-card animate-slide-up" style="animation-delay: {{ $loop->index * 0.1 }}s; --gradient-start: var(--{{ $stat['color'] }}-start); --gradient-end: var(--{{ $stat['color'] }}-end); --icon-bg-start: var(--{{ $stat['color'] }}-light-start); --icon-bg-end: var(--{{ $stat['color'] }}-light-end); --icon-color: var(--{{ $stat['color'] }}-icon);">
                    <div class="metric-icon">
                        <flux:icon name="{{ $stat['icon'] }}" class="w-4 h-4" />
                    </div>
                    <div class="metric-value">{{ number_format($stat['value']) }}</div>
                    <div class="metric-label">{{ $stat['label'] }}</div>
                    <div class="metric-trend {{ $stat['growth'] >= 0 ? 'trend-up' : 'trend-down' }}">
                        <flux:icon name="{{ $stat['growth'] >= 0 ? 'arrow-trending-up' : 'arrow-trending-down' }}" class="w-2.5 h-2.5" />
                        {{ abs($stat['growth']) }}%
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Main Content -->
    <div>
            <div class="modern-card animate-slide-up" style="animation-delay: 0.4s;">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">All Events</h2>
                        <p class="text-xs text-gray-500 mt-1">Manage and monitor your event schedule</p>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click="$set('status', 'all')"
                            class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $status == 'all' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            All
                        </button>
                        <button wire:click="$set('status', 'active')"
                            class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $status == 'active' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            Active
                        </button>
                        <button wire:click="$set('status', 'completed')"
                            class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $status == 'completed' ? 'bg-gray-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                            Completed
                        </button>
                    </div>
                </div>

                <!-- Search Bar -->
                <div class="mb-4">
                    <div class="relative">
                        <input wire:model.live.debounce.300ms="search"
                               type="text"
                               placeholder="Search events..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                        <div class="absolute left-3 top-2.5">
                            <flux:icon name="magnifying-glass" class="w-4 h-4 text-gray-400" />
                        </div>
                    </div>
                </div>

                <!-- Events Table -->
                <div class="overflow-x-auto">
                    <table class="event-table w-full">
                        <thead>
                            <tr>
                                <th class="text-left">Event Details</th>
                                <th class="text-left">Schedule</th>
                                <th class="text-center">Participants</th>
                                <th class="text-center">Emails</th>
                                <th class="text-center">Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                                @php
                                    $emailStats = $event->emailJobs->groupBy('status')->map->sum('count');
                                    $fillPercentage = $event->max_participants
                                        ? min(100, round(($event->clients_count / $event->max_participants) * 100))
                                        : 0;
                                    $daysUntil = ceil(now()->diffInDays($event->event_date, false));
                                @endphp
                                <tr wire:key="event-{{ $event->id }}">
                                    <td>
                                        <div class="flex items-start gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-sm">
                                                {{ substr($event->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <a href="/events/{{ $event->id }}"
                                                   class="font-semibold text-gray-900 hover:text-indigo-600 transition-colors duration-200">
                                                    {{ $event->name }}
                                                </a>
                                                @if($event->max_participants)
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        Max capacity: {{ $event->max_participants }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <flux:icon name="calendar" class="w-4 h-4 text-gray-400" />
                                            <div>
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ $event->event_date->format('M j, Y') }}
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
                                                </div>
                                            </div>
                                        </div>
                                        @if($daysUntil >= 0 && $daysUntil <= 7)
                                            <span class="inline-block mt-1 text-xs font-semibold px-2 py-0.5 rounded-full
                                                {{ $daysUntil <= 1 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">
                                                {{ $daysUntil == 0 ? 'Today' : ($daysUntil == 1 ? 'Tomorrow' : 'In ' . $daysUntil . ' days') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($event->max_participants)
                                            <div class="inline-flex flex-col items-center">
                                                <div class="text-sm font-semibold text-gray-900">
                                                    {{ $event->clients_count }}/{{ $event->max_participants }}
                                                </div>
                                                <div class="w-20 h-1.5 bg-gray-200 rounded-full mt-1">
                                                    <div class="h-full rounded-full transition-all duration-300
                                                        {{ $fillPercentage >= 90 ? 'bg-red-500' : ($fillPercentage >= 70 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                                         style="width: {{ $fillPercentage }}%">
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-sm font-semibold text-gray-900">
                                                {{ $event->clients_count }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="inline-flex flex-col gap-0.5">
                                            @if($emailStats->get('sent', 0) > 0)
                                                <span class="text-xs text-emerald-600 font-medium">
                                                    {{ $emailStats->get('sent', 0) }} sent
                                                </span>
                                            @endif
                                            @if($emailStats->get('pending', 0) > 0)
                                                <span class="text-xs text-amber-600 font-medium">
                                                    {{ $emailStats->get('pending', 0) }} pending
                                                </span>
                                            @endif
                                            @if($emailStats->get('failed', 0) > 0)
                                                <span class="text-xs text-red-600 font-medium">
                                                    {{ $emailStats->get('failed', 0) }} failed
                                                </span>
                                            @endif
                                            @if($emailStats->sum() == 0)
                                                <span class="text-xs text-gray-400">No emails</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <select wire:change="updateStatus({{ $event->id }}, $event.target.value)"
                                            class="status-badge status-badge-{{ $event->status }} border-0 cursor-pointer">
                                            <option value="active" @selected($event->status === 'active')>Active</option>
                                            <option value="cancelled" @selected($event->status === 'cancelled')>Cancelled</option>
                                            <option value="completed" @selected($event->status === 'completed')>Completed</option>
                                        </select>
                                    </td>
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <button onclick="window.location.href='/events/{{ $event->id }}'"
                                                class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                title="View Details">
                                                <flux:icon name="eye" class="w-4 h-4" />
                                            </button>
                                            <button wire:navigate href="/events/{{ $event->id }}/participants"
                                                class="p-1.5 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors"
                                                title="View Participants">
                                                <flux:icon name="users" class="w-4 h-4" />
                                            </button>
                                            <button wire:navigate href="/events/{{ $event->id }}/emails"
                                                class="p-1.5 text-gray-500 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition-colors"
                                                title="Email Status">
                                                <flux:icon name="envelope" class="w-4 h-4" />
                                            </button>
                                            <button wire:navigate href="/events/{{ $event->id }}/register"
                                                class="p-1.5 text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors"
                                                title="Register Participant">
                                                <flux:icon name="user-plus" class="w-4 h-4" />
                                            </button>
                                            <button wire:navigate href="/events/{{ $event->id }}/edit"
                                                class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                                title="Edit Event">
                                                <flux:icon name="pencil" class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-12">
                                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                                            <flux:icon name="calendar" class="w-8 h-8 text-gray-400" />
                                        </div>
                                        <p class="text-gray-500 mb-4">No events found</p>
                                        <a href="/events/create" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium">
                                            <flux:icon name="plus" class="w-4 h-4" />
                                            Create First Event
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if($events->hasPages())
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        {{ $events->links() }}
                    </div>
                @endif
            </div>
    </div>
</div>