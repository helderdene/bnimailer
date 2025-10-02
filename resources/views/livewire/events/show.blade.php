<?php

use App\Models\Event;
use Livewire\Volt\Component;

new class extends Component {
    public Event $event;

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function with(): array
    {
        // Get event statistics
        $stats = [
            'total_participants' => $this->event->clients()->count(),
            'attended' => $this->event->clients()->where('attendance_status', 'attended')->count(),
            'did_not_attend' => $this->event->clients()->where('attendance_status', 'did_not_attend')->count(),
            'pending' => $this->event->clients()->where('attendance_status', 'pending')->count(),
        ];

        // Get email statistics from email logs (actual sent emails)
        $emailStats = $this->event->emailLogs()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return [
            'stats' => $stats,
            'emailStats' => [
                'total' => $emailStats->sum(),
                'sent' => $emailStats->get('sent', 0),
                'pending' => $emailStats->get('pending', 0),
                'failed' => $emailStats->get('failed', 0),
            ],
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 8px;
        }

        .stat-label {
            font-size: 12px;
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .info-item {
            padding: 16px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        .info-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            margin-bottom: 6px;
        }

        .info-value {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .status-cancelled {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        .status-completed {
            background: rgba(107, 114, 128, 0.1);
            color: #4b5563;
        }

        /* Action Buttons */
        .action-btn {
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .action-btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
        }

        .action-btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(99, 102, 241, 0.2);
        }

        .action-btn-secondary {
            background: white;
            color: #64748b;
            border: 2px solid #e2e8f0;
        }

        .action-btn-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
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

            .stat-card {
                background: #1e293b;
                border-color: #334155;
            }

            .info-item {
                background: #1e293b;
                border-color: #334155;
            }

            .info-value {
                color: #f1f5f9;
            }
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">
                    {{ $event->name }}
                </h1>
                <p class="text-gray-500 mt-2">
                    <flux:icon name="calendar" class="w-4 h-4 inline mr-1" />
                    {{ $event->event_date->format('F j, Y') }} at {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
                    <span class="mx-2">·</span>
                    <flux:icon name="globe-alt" class="w-4 h-4 inline mr-1" />
                    {{ $event->timezone }}
                </p>
            </div>
            <div>
                <span class="status-badge status-{{ $event->status }}">
                    <flux:icon name="{{ match($event->status) {
                        'active' => 'check-circle',
                        'cancelled' => 'x-circle',
                        'completed' => 'check',
                        default => 'question-mark-circle'
                    } }}" class="w-4 h-4" />
                    {{ ucfirst($event->status) }}
                </span>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="flex flex-wrap gap-3 mb-8 animate-slide-up" style="animation-delay: 0.1s;">
        <button onclick="window.location.href='/events/{{ $event->id }}/participants'"
            class="action-btn action-btn-secondary">
            <flux:icon name="users" class="w-4 h-4" />
            View Participants
        </button>
        <button onclick="window.location.href='/events/{{ $event->id }}/emails'"
            class="action-btn action-btn-secondary">
            <flux:icon name="envelope" class="w-4 h-4" />
            Email Status
        </button>
        <livewire:events.export-attendance-button :event="$event" />
        <button onclick="window.location.href='/events/{{ $event->id }}/register'"
            class="action-btn action-btn-primary">
            <flux:icon name="user-plus" class="w-4 h-4" />
            Register Participant
        </button>
        <button onclick="window.location.href='/events'"
            class="action-btn action-btn-secondary">
            <flux:icon name="arrow-left" class="w-4 h-4" />
            Back to Events
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8 animate-slide-up" style="animation-delay: 0.2s;">
        <div class="stat-card">
            <div class="stat-value text-indigo-600">{{ $stats['total_participants'] }}</div>
            <div class="stat-label">Total Registered</div>
            @if($event->max_participants)
                <div class="mt-3">
                    <div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full transition-all duration-500"
                             style="width: {{ min(100, ($stats['total_participants'] / $event->max_participants) * 100) }}%">
                        </div>
                    </div>
                    <div class="text-xs text-gray-500 mt-1">{{ round(($stats['total_participants'] / $event->max_participants) * 100) }}% capacity</div>
                </div>
            @endif
        </div>

        <div class="stat-card">
            <div class="stat-value text-emerald-600">{{ $stats['attended'] }}</div>
            <div class="stat-label">Attended</div>
            @if($stats['total_participants'] > 0)
                <div class="text-xs text-gray-400 mt-2">
                    {{ round(($stats['attended'] / $stats['total_participants']) * 100) }}% attendance rate
                </div>
            @endif
        </div>

        <div class="stat-card">
            <div class="stat-value text-amber-600">{{ $stats['pending'] }}</div>
            <div class="stat-label">Pending</div>
        </div>

        <div class="stat-card">
            <div class="stat-value text-blue-600">{{ $emailStats['sent'] }}</div>
            <div class="stat-label">Emails Sent</div>
            @if($emailStats['total'] > 0)
                <div class="text-xs text-gray-400 mt-2">
                    {{ round(($emailStats['sent'] / $emailStats['total']) * 100) }}% delivered
                </div>
            @endif
        </div>
    </div>

    <!-- Event Details -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Event Information -->
        <div class="modern-card animate-slide-up" style="animation-delay: 0.3s;">
            <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center">
                    <flux:icon name="information-circle" class="w-4 h-4 text-white" />
                </div>
                Event Information
            </h2>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Event Date</div>
                    <div class="info-value">{{ $event->event_date->format('l, F j, Y') }}</div>
                </div>

                <div class="info-item">
                    <div class="info-label">Event Time</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }} {{ $event->timezone }}</div>
                </div>

                <div class="info-item">
                    <div class="info-label">Meeting Link</div>
                    <div class="info-value">
                        <a href="{{ $event->meeting_link }}" target="_blank" class="text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                            <flux:icon name="video-camera" class="w-4 h-4" />
                            Join Meeting
                        </a>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Max Participants</div>
                    <div class="info-value">{{ $event->max_participants ?: 'Unlimited' }}</div>
                </div>

                <div class="info-item">
                    <div class="info-label">Attendance Updated</div>
                    <div class="info-value">
                        @if($event->attendance_updated)
                            <span class="text-emerald-600">✓ Yes</span>
                        @else
                            <span class="text-amber-600">Pending</span>
                        @endif
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Created</div>
                    <div class="info-value">{{ $event->created_at->format('M j, Y') }}</div>
                </div>
            </div>

            @if($event->description)
                <div class="mt-6 p-4 bg-gray-50 rounded-lg">
                    <div class="info-label mb-2">Description</div>
                    <div class="text-sm text-gray-700">{{ $event->description }}</div>
                </div>
            @endif
        </div>

        <!-- Email Campaign Status -->
        <div class="modern-card animate-slide-up" style="animation-delay: 0.4s;">
            <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center">
                    <flux:icon name="envelope" class="w-4 h-4 text-white" />
                </div>
                Email Campaign
            </h2>

            <div class="space-y-4">
                <!-- Email Progress -->
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm font-medium text-gray-700">Campaign Progress</span>
                        <span class="text-sm text-gray-500">{{ $emailStats['sent'] }}/{{ $emailStats['total'] }}</span>
                    </div>
                    <div class="w-full h-3 bg-gray-200 rounded-full overflow-hidden">
                        @if($emailStats['total'] > 0)
                            <div class="h-full bg-gradient-to-r from-purple-500 to-pink-500 rounded-full transition-all duration-500"
                                 style="width: {{ ($emailStats['sent'] / $emailStats['total']) * 100 }}%">
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Email Stats -->
                <div class="grid grid-cols-3 gap-4 mt-6">
                    <div class="text-center p-4 bg-emerald-50 rounded-lg">
                        <div class="text-2xl font-bold text-emerald-600">{{ $emailStats['sent'] }}</div>
                        <div class="text-xs text-emerald-700 mt-1">Sent</div>
                    </div>
                    <div class="text-center p-4 bg-amber-50 rounded-lg">
                        <div class="text-2xl font-bold text-amber-600">{{ $emailStats['pending'] }}</div>
                        <div class="text-xs text-amber-700 mt-1">Pending</div>
                    </div>
                    <div class="text-center p-4 bg-red-50 rounded-lg">
                        <div class="text-2xl font-bold text-red-600">{{ $emailStats['failed'] }}</div>
                        <div class="text-xs text-red-700 mt-1">Failed</div>
                    </div>
                </div>

                <!-- View Details Link -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <a href="/events/{{ $event->id }}/emails"
                       class="text-indigo-600 hover:text-indigo-800 font-medium text-sm flex items-center justify-center gap-2">
                        View Email Details
                        <flux:icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Participant Summary -->
    <div class="modern-card mt-6 animate-slide-up" style="animation-delay: 0.5s;">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-500 flex items-center justify-center">
                    <flux:icon name="users" class="w-4 h-4 text-white" />
                </div>
                Participant Summary
            </h2>
            <a href="/events/{{ $event->id }}/participants"
               class="text-indigo-600 hover:text-indigo-800 font-medium text-sm flex items-center gap-2">
                View All
                <flux:icon name="arrow-right" class="w-4 h-4" />
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="text-center p-6 bg-emerald-50 rounded-lg">
                <flux:icon name="check-circle" class="w-8 h-8 text-emerald-600 mx-auto mb-2" />
                <div class="text-3xl font-bold text-emerald-700">{{ $stats['attended'] }}</div>
                <div class="text-sm text-emerald-700 mt-1">Attended</div>
            </div>
            <div class="text-center p-6 bg-red-50 rounded-lg">
                <flux:icon name="x-circle" class="w-8 h-8 text-red-600 mx-auto mb-2" />
                <div class="text-3xl font-bold text-red-700">{{ $stats['did_not_attend'] }}</div>
                <div class="text-sm text-red-700 mt-1">Did Not Attend</div>
            </div>
            <div class="text-center p-6 bg-amber-50 rounded-lg">
                <flux:icon name="clock" class="w-8 h-8 text-amber-600 mx-auto mb-2" />
                <div class="text-3xl font-bold text-amber-700">{{ $stats['pending'] }}</div>
                <div class="text-sm text-amber-700 mt-1">Pending</div>
            </div>
        </div>
    </div>
</div>