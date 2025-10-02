<?php

use App\Models\Event;
use App\Models\Client;
use App\Models\EmailJob;
use App\Services\EventService;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;

new #[Layout('components.layouts.app.sidebar')] class extends Component {
    public array $stats = [];
    public $upcomingEvents;
    public $recentActivity;
    public array $emailMetrics = [];
    public array $attendanceMetrics = [];
    public array $weeklyData = [];
    public array $eventTrends = [];

    public function mount(EventService $eventService)
    {
        // Get general stats with trends
        $currentMonth = Event::whereMonth('created_at', now()->month)->count();
        $lastMonth = Event::whereMonth('created_at', now()->subMonth()->month)->count();
        $eventGrowth = $lastMonth > 0 ? round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1) : 0;

        $currentParticipants = Client::whereMonth('created_at', now()->month)->count();
        $lastParticipants = Client::whereMonth('created_at', now()->subMonth()->month)->count();
        $participantGrowth = $lastParticipants > 0 ? round((($currentParticipants - $lastParticipants) / $lastParticipants) * 100, 1) : 0;

        $this->stats = [
            'total_events' => [
                'value' => Event::count(),
                'label' => 'Total Events',
                'growth' => $eventGrowth,
                'icon' => 'calendar',
                'color' => 'indigo'
            ],
            'active_events' => [
                'value' => Event::where('status', 'active')->count(),
                'label' => 'Active Events',
                'growth' => 12.5,
                'icon' => 'sparkles',
                'color' => 'emerald'
            ],
            'total_participants' => [
                'value' => Client::count(),
                'label' => 'Total Participants',
                'growth' => $participantGrowth,
                'icon' => 'users',
                'color' => 'blue'
            ],
            'emails_sent' => [
                'value' => \App\Models\EmailLog::where('status', 'sent')->count(),
                'label' => 'Emails Sent',
                'growth' => 8.3,
                'icon' => 'envelope',
                'color' => 'purple'
            ],
        ];

        // Get weekly registration data for chart
        $this->weeklyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $this->weeklyData[] = [
                'day' => $date->format('D'),
                'date' => $date->format('M j'),
                'registrations' => Client::whereDate('created_at', $date)->count(),
                'emails' => \App\Models\EmailLog::whereDate('created_at', $date)->where('status', 'sent')->count(),
            ];
        }

        // Get upcoming events with more details
        $this->upcomingEvents = Event::upcoming()
            ->withCount('clients')
            ->with(['clients' => function($q) {
                $q->latest()->limit(5);
            }])
            ->limit(4)
            ->get()
            ->map(function($event) {
                $event->fill_percentage = $event->max_participants
                    ? min(100, round(($event->clients_count / $event->max_participants) * 100))
                    : 0;
                $event->days_until = ceil(now()->diffInDays($event->event_date, false));
                return $event;
            });

        // Get email metrics with more detail from EmailLog model
        $emailStats = \App\Models\EmailLog::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get();

        $this->emailMetrics = [
            'sent' => $emailStats->where('status', 'sent')->sum('count'),
            'pending' => $emailStats->where('status', 'pending')->sum('count'),
            'failed' => $emailStats->where('status', 'failed')->sum('count'),
            'total' => $emailStats->sum('count'),
            'by_type' => [
                'welcome' => 0,
                'reminder' => 0,
                'follow_up' => 0,
            ]
        ];

        // Get attendance metrics with rates
        $attendanceStats = Client::select('attendance_status', DB::raw('count(*) as count'))
            ->whereHas('event', function($q) {
                $q->where('status', 'completed');
            })
            ->groupBy('attendance_status')
            ->get()
            ->pluck('count', 'attendance_status');

        $total = $attendanceStats->sum();
        $this->attendanceMetrics = [
            'attended' => $attendanceStats->get('attended', 0),
            'did_not_attend' => $attendanceStats->get('did_not_attend', 0),
            'pending' => $attendanceStats->get('pending', 0),
            'rate' => $total > 0 ? round(($attendanceStats->get('attended', 0) / $total) * 100, 1) : 0,
        ];

        // Get recent activity with more context
        $this->recentActivity = DB::table('event_activities')
            ->join('events', 'event_activities.event_id', '=', 'events.id')
            ->leftJoin('users', 'event_activities.user_id', '=', 'users.id')
            ->select(
                'event_activities.*',
                'events.name as event_name',
                'users.name as user_name'
            )
            ->orderBy('event_activities.created_at', 'desc')
            ->limit(8)
            ->get()
            ->map(function ($activity) {
                $activity->data = json_decode($activity->data);
                $activity->time_ago = \Carbon\Carbon::parse($activity->created_at)->diffForHumans();
                return $activity;
            });
    }

    public function getActivityIcon($action): array
    {
        $icons = [
            'created' => ['name' => 'plus-circle', 'color' => 'emerald'],
            'status_changed' => ['name' => 'arrow-path', 'color' => 'blue'],
            'client_registered' => ['name' => 'user-plus', 'color' => 'indigo'],
            'attendance_updated' => ['name' => 'check-circle', 'color' => 'green'],
            'email_sent' => ['name' => 'envelope', 'color' => 'purple'],
            'client_removed' => ['name' => 'user-minus', 'color' => 'red'],
        ];

        return $icons[$action] ?? ['name' => 'sparkles', 'color' => 'gray'];
    }

    public function getActivityDescription($activity): string
    {
        $descriptions = [
            'created' => 'Event created',
            'status_changed' => 'Status updated to ' . ($activity->data->new_status ?? ''),
            'client_registered' => ($activity->data->count ?? 1) . ' new registration(s)',
            'attendance_updated' => 'Attendance marked',
            'email_sent' => 'Email campaign sent',
            'client_removed' => 'Participant removed',
        ];

        return $descriptions[$activity->action] ?? ucfirst(str_replace('_', ' ', $activity->action));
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

        /* Chart Styles */
        .chart-wrapper {
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
            overflow-x: auto;
            overflow-y: hidden;
        }

        .chart-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 12px;
            min-width: 500px;
        }

        .chart-day {
            text-align: center;
            min-width: 60px;
        }

        .chart-day-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .chart-date {
            font-size: 10px;
            color: #94a3b8;
            margin-bottom: 12px;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 4px;
            height: 120px;
            margin-bottom: 8px;
        }

        .chart-bar {
            width: 20px;
            border-radius: 4px 4px 0 0;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            min-height: 4px;
        }

        /* Custom scrollbar for chart wrapper */
        .chart-wrapper::-webkit-scrollbar {
            height: 6px;
        }

        .chart-wrapper::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 3px;
        }

        .chart-wrapper::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        .chart-wrapper::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Mobile responsive adjustments */
        @media (max-width: 640px) {
            .chart-wrapper {
                padding: 12px;
                margin-top: 12px;
                -webkit-overflow-scrolling: touch;
            }

            .chart-grid {
                gap: 6px;
                min-width: 420px;
            }

            .chart-day {
                min-width: 50px;
            }

            .chart-day-label {
                font-size: 10px;
            }

            .chart-date {
                font-size: 9px;
                margin-bottom: 8px;
            }

            .chart-bars {
                height: 80px;
                gap: 2px;
                margin-bottom: 4px;
            }

            .chart-bar {
                width: 16px;
            }

            .chart-metric-value {
                font-size: 12px;
            }

            .chart-metric-label {
                font-size: 8px;
            }
        }

        .chart-bar-registrations {
            background: linear-gradient(180deg, #6366f1 0%, #818cf8 100%);
        }

        .chart-bar-emails {
            background: linear-gradient(180deg, #10b981 0%, #34d399 100%);
        }

        .chart-bar:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
        }

        .chart-bar-value {
            position: absolute;
            top: -18px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 10px;
            font-weight: 700;
            color: #1e293b;
            white-space: nowrap;
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .chart-bar:hover .chart-bar-value {
            opacity: 1;
        }

        .chart-metrics {
            display: flex;
            gap: 8px;
            margin-top: 4px;
        }

        .chart-metric {
            flex: 1;
            text-align: center;
            padding: 4px;
            border-radius: 4px;
            background: #f1f5f9;
        }

        .chart-metric-value {
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
        }

        .chart-metric-label {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .chart-metric-registrations .chart-metric-value {
            color: #6366f1;
        }

        .chart-metric-emails .chart-metric-value {
            color: #10b981;
        }

        /* Event Cards */
        .event-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .event-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        .event-card::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, transparent 50%, rgba(99, 102, 241, 0.05) 50%);
        }

        /* Progress Bars */
        .progress-ring {
            transform: rotate(-90deg);
        }

        .progress-ring-bg {
            stroke: #e2e8f0;
            stroke-width: 4;
            fill: none;
        }

        .progress-ring-fill {
            stroke-width: 4;
            fill: none;
            stroke-linecap: round;
            transition: stroke-dashoffset 0.5s ease;
        }

        /* Activity Feed */
        .activity-feed-item {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
            transition: all 0.2s ease;
        }

        .activity-feed-item:hover {
            background: #fafbfc;
            margin: 0 -12px;
            padding: 12px 12px;
        }

        .activity-feed-item:last-child {
            border-bottom: none;
        }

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

            .metric-card {
                background: #1e293b;
                border-color: rgba(255, 255, 255, 0.1);
            }

            .event-card {
                background: #1e293b;
                border-color: #334155;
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
                <h1 class="text-2xl font-bold text-gray-900">
                    Your Dashboard
                </h1>
                <p class="text-gray-500 mt-1 text-sm">Welcome back, {{ auth()->user()->name }}! Here's what's happening with your events.</p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.location.href='/events/create'"
                    class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-medium rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2 text-sm">
                    <flux:icon name="plus" class="w-4 h-4" />
                    New Event
                </button>
            </div>
        </div>
    </div>

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        @foreach($stats as $key => $stat)
            <div class="metric-card animate-slide-up" style="animation-delay: {{ $loop->index * 0.1 }}s; --gradient-start: var(--{{ $stat['color'] }}-start); --gradient-end: var(--{{ $stat['color'] }}-end); --icon-bg-start: var(--{{ $stat['color'] }}-light-start); --icon-bg-end: var(--{{ $stat['color'] }}-light-end); --icon-color: var(--{{ $stat['color'] }}-icon);">
                <style>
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
                </style>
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

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Left Column -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Weekly Activity Chart -->
            <div class="modern-card animate-slide-up" style="animation-delay: 0.4s;">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Weekly Activity</h2>
                        <p class="text-xs text-gray-500 mt-1">Last 7 days performance overview</p>
                    </div>
                    <div class="flex gap-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-3 rounded-sm bg-gradient-to-r from-indigo-500 to-indigo-600"></div>
                            <span class="text-xs font-medium text-gray-700">Registrations</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-3 rounded-sm bg-gradient-to-r from-emerald-500 to-emerald-600"></div>
                            <span class="text-xs font-medium text-gray-700">Emails Sent</span>
                        </div>
                    </div>
                </div>

                <div class="chart-wrapper">
                    @php
                        $maxRegistrations = max(array_column($weeklyData, 'registrations')) ?: 1;
                        $maxEmails = max(array_column($weeklyData, 'emails')) ?: 1;
                        $maxHeight = 100; // Maximum bar height in pixels
                        $totalRegistrations = array_sum(array_column($weeklyData, 'registrations'));
                        $totalEmails = array_sum(array_column($weeklyData, 'emails'));
                    @endphp

                    <!-- Summary Stats -->
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <div class="bg-white rounded-lg p-3 border border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-2xl font-bold text-indigo-600">{{ $totalRegistrations }}</div>
                                    <div class="text-xs text-gray-500">Total Registrations</div>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center">
                                    <flux:icon name="user-plus" class="w-5 h-5 text-indigo-600" />
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-3 border border-gray-100">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-2xl font-bold text-emerald-600">{{ $totalEmails }}</div>
                                    <div class="text-xs text-gray-500">Emails Sent</div>
                                </div>
                                <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center">
                                    <flux:icon name="envelope" class="w-5 h-5 text-emerald-600" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chart Grid -->
                    <div class="chart-grid">
                        @foreach($weeklyData as $index => $day)
                            @php
                                $isToday = $index == count($weeklyData) - 1;
                                $regHeight = $day['registrations'] > 0 ? max(10, ($day['registrations'] / $maxRegistrations) * $maxHeight) : 4;
                                $emailHeight = $day['emails'] > 0 ? max(10, ($day['emails'] / $maxEmails) * $maxHeight) : 4;
                            @endphp
                            <div class="chart-day {{ $isToday ? 'relative' : '' }}">
                                @if($isToday)
                                    <div class="absolute -top-1 -left-1 -right-1 bottom-0 bg-gradient-to-b from-blue-50 to-transparent rounded-lg opacity-50"></div>
                                @endif
                                <div class="chart-day-label {{ $isToday ? 'text-blue-600' : '' }}">{{ $day['day'] }}</div>
                                <div class="chart-date">{{ $day['date'] }}</div>

                                <div class="chart-bars">
                                    <div class="chart-bar chart-bar-registrations"
                                         style="height: {{ $regHeight }}px;"
                                         title="{{ $day['registrations'] }} registrations">
                                        <span class="chart-bar-value">{{ $day['registrations'] }}</span>
                                    </div>
                                    <div class="chart-bar chart-bar-emails"
                                         style="height: {{ $emailHeight }}px;"
                                         title="{{ $day['emails'] }} emails">
                                        <span class="chart-bar-value">{{ $day['emails'] }}</span>
                                    </div>
                                </div>

                                <div class="chart-metrics">
                                    <div class="chart-metric chart-metric-registrations">
                                        <div class="chart-metric-value">{{ $day['registrations'] }}</div>
                                        <div class="chart-metric-label">Reg</div>
                                    </div>
                                    <div class="chart-metric chart-metric-emails">
                                        <div class="chart-metric-value">{{ $day['emails'] }}</div>
                                        <div class="chart-metric-label">Email</div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @php
                        $avgRegistrations = round($totalRegistrations / 7, 1);
                        $avgEmails = round($totalEmails / 7, 1);
                    @endphp

                    <!-- Bottom Stats -->
                    <div class="mt-4 pt-3 border-t border-gray-100 flex justify-between text-xs">
                        <div class="text-gray-500">
                            Daily Average: <span class="font-semibold text-indigo-600">{{ $avgRegistrations }} reg</span> / <span class="font-semibold text-emerald-600">{{ $avgEmails }} emails</span>
                        </div>
                        <div class="text-gray-400">
                            @if($index == count($weeklyData) - 1)
                                <span class="text-blue-600 font-semibold">↑ Today</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Events -->
            <div class="modern-card animate-slide-up" style="animation-delay: 0.5s;">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Upcoming Events</h2>
                    <a href="/events" class="text-sm text-indigo-600 hover:text-indigo-700 font-medium">View all →</a>
                </div>

                @if($upcomingEvents->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($upcomingEvents as $event)
                            <div class="event-card">
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-900 text-sm mb-1">{{ $event->name }}</h3>
                                        <div class="flex items-center gap-3 text-xs text-gray-500">
                                            <span class="flex items-center gap-1">
                                                <flux:icon name="calendar" class="w-3 h-3" />
                                                {{ $event->event_date->format('M j') }}
                                            </span>
                                            <span class="flex items-center gap-1">
                                                <flux:icon name="clock" class="w-3 h-3" />
                                                {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
                                            </span>
                                        </div>
                                    </div>
                                    @if($event->days_until >= 0)
                                        <span class="text-xs font-semibold px-2 py-1 rounded-full
                                            {{ $event->days_until <= 3 ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700' }}">
                                            {{ $event->days_until == 0 ? 'Today' : ($event->days_until == 1 ? 'Tomorrow' : $event->days_until . ' days') }}
                                        </span>
                                    @endif
                                </div>

                                @if($event->max_participants)
                                    <div class="mt-4">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-xs text-gray-600">Registration Progress</span>
                                            <span class="text-xs font-semibold text-gray-700">
                                                {{ $event->clients_count }}/{{ $event->max_participants }}
                                            </span>
                                        </div>
                                        <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-500
                                                {{ $event->fill_percentage >= 90 ? 'bg-gradient-to-r from-red-400 to-red-500' :
                                                   ($event->fill_percentage >= 70 ? 'bg-gradient-to-r from-yellow-400 to-orange-400' :
                                                    'bg-gradient-to-r from-green-400 to-emerald-500') }}"
                                                 style="width: {{ $event->fill_percentage }}%">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if($event->clients->count() > 0)
                                    <div class="mt-4 flex items-center gap-2">
                                        <div class="flex -space-x-2">
                                            @foreach($event->clients->take(4) as $client)
                                                <div class="w-7 h-7 rounded-full bg-gradient-to-br from-indigo-400 to-purple-400 border-2 border-white flex items-center justify-center text-white text-xs font-semibold">
                                                    {{ substr($client->name, 0, 1) }}
                                                </div>
                                            @endforeach
                                            @if($event->clients_count > 4)
                                                <div class="w-7 h-7 rounded-full bg-gray-200 border-2 border-white flex items-center justify-center text-gray-600 text-xs font-semibold">
                                                    +{{ $event->clients_count - 4 }}
                                                </div>
                                            @endif
                                        </div>
                                        <span class="text-xs text-gray-500">recent registrations</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-12">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                            <flux:icon name="calendar" class="w-8 h-8 text-gray-400" />
                        </div>
                        <p class="text-gray-500 mb-4">No upcoming events scheduled</p>
                        <a href="/events/create" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium">
                            <flux:icon name="plus" class="w-4 h-4" />
                            Create First Event
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Column -->
        <div class="space-y-6">
            <!-- Queue Health Widget -->
            <div class="mb-6">
                @livewire('queue-health-widget')
            </div>

            <!-- Email Performance -->
            <div class="modern-card animate-slide-up" style="animation-delay: 0.6s;">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-900">Email Performance</h2>
                    <flux:icon name="envelope" class="w-5 h-5 text-gray-400" />
                </div>

                @php
                    $maxValue = max($emailMetrics['sent'], $emailMetrics['pending'], $emailMetrics['failed']) ?: 1;
                    $sentPercentage = $emailMetrics['total'] > 0 ? ($emailMetrics['sent'] / $emailMetrics['total']) * 100 : 0;
                    $pendingPercentage = $emailMetrics['total'] > 0 ? ($emailMetrics['pending'] / $emailMetrics['total']) * 100 : 0;
                    $failedPercentage = $emailMetrics['total'] > 0 ? ($emailMetrics['failed'] / $emailMetrics['total']) * 100 : 0;
                @endphp

                <!-- Summary Stats -->
                <div class="grid grid-cols-3 gap-2 mb-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-emerald-600">{{ number_format($emailMetrics['sent']) }}</div>
                        <div class="text-xs text-gray-500">Sent</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-amber-600">{{ number_format($emailMetrics['pending']) }}</div>
                        <div class="text-xs text-gray-500">Pending</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-red-600">{{ number_format($emailMetrics['failed']) }}</div>
                        <div class="text-xs text-gray-500">Failed</div>
                    </div>
                </div>

                <!-- Bar Chart -->
                <div class="space-y-3 mb-4">
                    <!-- Sent Bar -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-medium text-gray-700">Sent</span>
                            <span class="text-xs text-gray-500">{{ round($sentPercentage) }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-8 relative">
                            <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-emerald-500 to-emerald-600 rounded-full flex items-center justify-end pr-2 transition-all duration-500"
                                 style="width: {{ max(($emailMetrics['sent'] > 0 ? 30 : 0), ($emailMetrics['sent'] / $maxValue) * 100) }}%">
                                <span class="text-xs font-semibold text-white">{{ $emailMetrics['sent'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Bar -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-medium text-gray-700">Pending</span>
                            <span class="text-xs text-gray-500">{{ round($pendingPercentage) }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-8 relative">
                            <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-amber-500 to-amber-600 rounded-full flex items-center justify-end pr-2 transition-all duration-500"
                                 style="width: {{ max(($emailMetrics['pending'] > 0 ? 30 : 0), ($emailMetrics['pending'] / $maxValue) * 100) }}%">
                                <span class="text-xs font-semibold text-white">{{ $emailMetrics['pending'] }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Failed Bar -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-medium text-gray-700">Failed</span>
                            <span class="text-xs text-gray-500">{{ round($failedPercentage) }}%</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-8 relative">
                            @if($emailMetrics['failed'] > 0)
                                <div class="absolute inset-y-0 left-0 bg-gradient-to-r from-red-500 to-red-600 rounded-full flex items-center justify-end pr-2 transition-all duration-500"
                                     style="width: {{ max(30, ($emailMetrics['failed'] / $maxValue) * 100) }}%">
                                    <span class="text-xs font-semibold text-white">{{ $emailMetrics['failed'] }}</span>
                                </div>
                            @else
                                <div class="absolute inset-y-0 left-0 flex items-center pl-2">
                                    <span class="text-xs text-gray-500">0</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Success Rate Badge -->
                <div class="bg-gradient-to-r from-emerald-50 to-green-50 rounded-lg p-4 border border-emerald-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xs text-emerald-600 font-medium">SUCCESS RATE</div>
                            <div class="text-2xl font-bold text-emerald-700 mt-1">
                                {{ round($sentPercentage) }}%
                            </div>
                        </div>
                        <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center">
                            <flux:icon name="check-circle" class="w-6 h-6 text-emerald-600" />
                        </div>
                    </div>
                </div>

                <!-- Email Types Breakdown -->
                @if(isset($emailMetrics['by_type']) && array_sum($emailMetrics['by_type']) > 0)
                <div class="mt-6 pt-6 border-t border-gray-100">
                    <div class="text-xs text-gray-500 font-semibold mb-3">BREAKDOWN BY TYPE</div>
                    <div class="grid grid-cols-3 gap-2">
                        <div class="text-center p-2 bg-gray-50 rounded-lg">
                            <div class="text-lg font-bold text-indigo-600">{{ $emailMetrics['by_type']['welcome'] ?? 0 }}</div>
                            <div class="text-xs text-gray-600">Welcome</div>
                        </div>
                        <div class="text-center p-2 bg-gray-50 rounded-lg">
                            <div class="text-lg font-bold text-purple-600">{{ $emailMetrics['by_type']['reminder'] ?? 0 }}</div>
                            <div class="text-xs text-gray-600">Reminders</div>
                        </div>
                        <div class="text-center p-2 bg-gray-50 rounded-lg">
                            <div class="text-lg font-bold text-blue-600">{{ $emailMetrics['by_type']['follow_up'] ?? 0 }}</div>
                            <div class="text-xs text-gray-600">Follow-ups</div>
                        </div>
                    </div>
                </div>
                @endif
            </div>

            <!-- Recent Activity -->
            <div class="modern-card animate-slide-up" style="animation-delay: 0.7s; border: 2px solid #f1f5f9;">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Recent Activity</h2>
                        <p class="text-xs text-gray-500 mt-0.5">Real-time event updates</p>
                    </div>
                    <div class="relative">
                        <span class="absolute top-0 right-0 -mt-1 -mr-1 flex h-3 w-3">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                        </span>
                        <flux:icon name="sparkles" class="w-5 h-5 text-gray-400" />
                    </div>
                </div>

                @if($recentActivity->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentActivity->take(6) as $index => $activity)
                            @php $activityIcon = $this->getActivityIcon($activity->action); @endphp
                            <div class="group relative flex gap-3 pb-3 {{ $index < 5 ? 'border-b border-gray-100' : '' }}">
                                <!-- Timeline Line -->
                                @if($index < $recentActivity->count() - 1)
                                    <div class="absolute left-5 top-10 bottom-0 w-px bg-gray-200"></div>
                                @endif

                                <!-- Icon -->
                                <div class="relative z-10 flex-shrink-0">
                                    <div class="w-10 h-10 rounded-full bg-{{ $activityIcon['color'] }}-50 border-2 border-white shadow-sm flex items-center justify-center">
                                        <flux:icon name="{{ $activityIcon['name'] }}" class="w-5 h-5 text-{{ $activityIcon['color'] }}-600" />
                                    </div>
                                </div>

                                <!-- Content -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1">
                                            <p class="text-sm font-medium text-gray-900 leading-tight">
                                                {{ $this->getActivityDescription($activity) }}
                                            </p>
                                            <p class="text-xs text-gray-600 mt-0.5">
                                                {{ $activity->event_name }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-xs text-gray-400">
                                            {{ $activity->time_ago }}
                                        </span>
                                        @if($index == 0)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Latest
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($recentActivity->count() > 6)
                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <button class="w-full text-center text-xs text-indigo-600 hover:text-indigo-700 font-medium">
                                View all activity →
                            </button>
                        </div>
                    @endif
                @else
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                            <flux:icon name="clock" class="w-8 h-8 text-gray-400" />
                        </div>
                        <p class="text-gray-500 text-sm">No recent activity</p>
                        <p class="text-xs text-gray-400 mt-1">Events will appear here as they happen</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>