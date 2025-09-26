<?php

use App\Models\Event;
use App\Models\EmailLog;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    public Event $event;

    #[Url]
    public string $search = '';

    #[Url]
    public string $statusFilter = 'all';

    #[Url]
    public string $typeFilter = 'all';

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function resendEmail(int $emailLogId)
    {
        $emailLog = EmailLog::findOrFail($emailLogId);

        // Verify this email belongs to this event
        if ($emailLog->event_id !== $this->event->id) {
            return;
        }

        // Reset the email log to pending status
        $emailLog->update([
            'status' => 'pending',
            'sent_at' => null,
            'retry_count' => 0,
            'error_message' => null,
        ]);

        // Dispatch job to resend
        $campaign = $emailLog->campaign;
        if ($campaign) {
            app(\App\Services\EmailCampaignService::class)->processCampaign($campaign);
        }

        $this->dispatch('email-resent', emailLogId: $emailLogId);
    }

    public function cancelEmail(int $emailLogId)
    {
        $emailLog = EmailLog::findOrFail($emailLogId);

        // Verify this email belongs to this event
        if ($emailLog->event_id !== $this->event->id) {
            return;
        }

        // Cancel the email log
        $emailLog->update([
            'status' => 'cancelled',
            'error_message' => 'Manually cancelled',
        ]);

        $this->dispatch('email-cancelled', emailLogId: $emailLogId);
    }

    protected function getEmailLogs()
    {
        $query = EmailLog::query()
            ->where('event_id', $this->event->id)
            ->with(['client', 'campaign']);

        // Apply search filter
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('recipient_email', 'like', "%{$this->search}%")
                  ->orWhereHas('client', function ($clientQuery) {
                      $clientQuery->where('name', 'like', "%{$this->search}%");
                  });
            });
        }

        // Apply status filter
        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        // Apply type filter
        if ($this->typeFilter !== 'all') {
            $query->where('email_type', $this->typeFilter);
        }

        return $query->orderBy('created_at', 'desc')->paginate(20);
    }

    public function with(): array
    {
        // Get email statistics for this event
        $emailStats = EmailLog::query()
            ->where('event_id', $this->event->id)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $typeStats = EmailLog::query()
            ->where('event_id', $this->event->id)
            ->select('email_type', DB::raw('count(*) as count'))
            ->groupBy('email_type')
            ->pluck('count', 'email_type');

        // Calculate delivery rate
        $totalSentOrFailed = $emailStats->get('sent', 0) + $emailStats->get('failed', 0);
        $deliveryRate = $totalSentOrFailed > 0
            ? round(($emailStats->get('sent', 0) / $totalSentOrFailed) * 100)
            : 0;

        return [
            'emailLogs' => $this->getEmailLogs(),
            'stats' => [
                'total' => $emailStats->sum(),
                'sent' => $emailStats->get('sent', 0),
                'pending' => $emailStats->get('pending', 0),
                'failed' => $emailStats->get('failed', 0),
                'cancelled' => $emailStats->get('cancelled', 0),
                'delivery_rate' => $deliveryRate,
            ],
            'typeStats' => [
                'welcome' => $typeStats->get('reminder_5day', 0), // Map to 5-day reminder
                'reminder' => $typeStats->get('reminder_1day', 0), // Map to 1-day reminder
                'success' => $typeStats->get('attendance_thank_you', 0) + $typeStats->get('attendance_based', 0),
                'no_show' => $typeStats->get('attendance_missed', 0),
                'follow_up' => $typeStats->get('follow_up', 0),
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
            padding: 16px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        /* Table Styles */
        .email-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .email-table thead {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .email-table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .email-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .email-table tbody tr:hover {
            background: #fafbfc;
        }

        .email-table td {
            padding: 14px 16px;
            font-size: 14px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-sent {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .status-pending {
            background: rgba(251, 191, 36, 0.1);
            color: #d97706;
        }

        .status-failed {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        .status-cancelled {
            background: rgba(107, 114, 128, 0.1);
            color: #4b5563;
        }

        /* Type Badge */
        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        /* Action Buttons */
        .action-btn {
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
            cursor: pointer;
            border: none;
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
            border: 1px solid #e2e8f0;
        }

        .action-btn-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }

        .action-btn-danger {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .action-btn-danger:hover {
            background: #fecaca;
        }

        /* Search Input */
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

        .modern-select {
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

        /* Campaign Type Cards */
        .campaign-card {
            background: white;
            border-radius: 10px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            text-align: center;
        }

        .campaign-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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

            .stat-card,
            .campaign-card {
                background: #1e293b;
                border-color: #334155;
            }

            .email-table {
                background: #1e293b;
            }

            .email-table thead {
                background: linear-gradient(180deg, #334155 0%, #1e293b 100%);
            }

            .email-table tbody tr:hover {
                background: #334155;
            }

            .modern-input,
            .modern-select {
                background: #1e293b;
                border-color: #334155;
                color: #f1f5f9;
            }

            .modern-input:focus,
            .modern-select:focus {
                border-color: #818cf8;
                box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.1);
            }
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Email Campaign Status
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">
                    {{ $event->name }} · {{ $event->event_date->format('F j, Y') }}
                </p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.location.href='/events/{{ $event->id }}'"
                    class="px-4 py-2 bg-purple-100 text-purple-700 font-medium rounded-lg hover:bg-purple-200 transition-all duration-200 flex items-center gap-2 text-sm">
                    <flux:icon name="users" class="w-4 h-4" />
                    View Participants
                </button>
                <button onclick="window.location.href='/events'"
                    class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-all duration-200 flex items-center gap-2 text-sm">
                    <flux:icon name="arrow-left" class="w-4 h-4" />
                    Back to Events
                </button>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6 animate-slide-up" style="animation-delay: 0.1s;">
        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="envelope" class="w-5 h-5 text-indigo-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Total Emails</div>
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="check-circle" class="w-5 h-5 text-emerald-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-emerald-600">{{ $stats['sent'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Sent</div>
                    @if($stats['sent'] > 0)
                        <div class="mt-2">
                            <div class="w-full h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-emerald-500 to-green-500 rounded-full transition-all duration-500"
                                     style="width: {{ $stats['delivery_rate'] }}%">
                                </div>
                            </div>
                            <div class="text-xs text-gray-400 mt-1">{{ $stats['delivery_rate'] }}% delivered</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="clock" class="w-5 h-5 text-amber-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-amber-600">{{ $stats['pending'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Pending</div>
                    @if($stats['pending'] > 0)
                        <div class="flex items-center justify-end gap-1 mt-1">
                            <span class="inline-flex h-2 w-2 rounded-full bg-amber-400 animate-pulse"></span>
                            <span class="text-xs text-amber-600">In queue</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-red-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="x-circle" class="w-5 h-5 text-red-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-red-600">{{ $stats['failed'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Failed</div>
                    @if($stats['failed'] > 0)
                        <div class="text-xs text-red-600 mt-1">Action needed</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-gray-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="no-symbol" class="w-5 h-5 text-gray-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-gray-600">{{ $stats['cancelled'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Cancelled</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Campaign Type Cards -->
    <div class="mb-6 animate-slide-up" style="animation-delay: 0.2s;">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Campaign Breakdown</h2>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div class="campaign-card">
                <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-purple-50 flex items-center justify-center">
                    <flux:icon name="sparkles" class="w-5 h-5 text-purple-600" />
                </div>
                <div class="text-2xl font-bold text-gray-900">{{ $typeStats['welcome'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">Welcome</div>
            </div>
            <div class="campaign-card">
                <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-blue-50 flex items-center justify-center">
                    <flux:icon name="bell" class="w-5 h-5 text-blue-600" />
                </div>
                <div class="text-2xl font-bold text-gray-900">{{ $typeStats['reminder'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">Reminder</div>
            </div>
            <div class="campaign-card">
                <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-green-50 flex items-center justify-center">
                    <flux:icon name="check-badge" class="w-5 h-5 text-green-600" />
                </div>
                <div class="text-2xl font-bold text-gray-900">{{ $typeStats['success'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">Success</div>
            </div>
            <div class="campaign-card">
                <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-orange-50 flex items-center justify-center">
                    <flux:icon name="exclamation-circle" class="w-5 h-5 text-orange-600" />
                </div>
                <div class="text-2xl font-bold text-gray-900">{{ $typeStats['no_show'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">No Show</div>
            </div>
            <div class="campaign-card">
                <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-indigo-50 flex items-center justify-center">
                    <flux:icon name="chat-bubble-left-right" class="w-5 h-5 text-indigo-600" />
                </div>
                <div class="text-2xl font-bold text-gray-900">{{ $typeStats['follow_up'] }}</div>
                <div class="text-xs text-gray-500 mt-0.5">Follow Up</div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.3s;">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Email Campaign Details</h2>
                <p class="text-xs text-gray-500 mt-1">Track and manage individual email status</p>
            </div>
            <div class="text-sm text-gray-500">
                {{ $emailLogs->total() }} total records
            </div>
        </div>

        <!-- Filters -->
        <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <div class="relative">
                    <input wire:model.live="search"
                           type="text"
                           placeholder="Search by name or email..."
                           class="modern-input pl-10">
                    <div class="absolute left-3 top-3">
                        <flux:icon name="magnifying-glass" class="w-4 h-4 text-gray-400" />
                    </div>
                </div>
            </div>
            <select wire:model.live="statusFilter" class="modern-select">
                <option value="all">All Status</option>
                <option value="sent">Sent</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <select wire:model.live="typeFilter" class="modern-select">
                <option value="all">All Types</option>
                <option value="reminder_5day">5-Day Reminder</option>
                <option value="reminder_1day">1-Day Reminder</option>
                <option value="attendance_thank_you">Thank You</option>
                <option value="attendance_missed">Missed Event</option>
                <option value="follow_up">Follow Up</option>
            </select>
        </div>

        <!-- Email Table -->
        <div class="overflow-x-auto">
            <table class="email-table w-full">
                <thead>
                    <tr>
                        <th class="text-left">Recipient</th>
                        <th class="text-left">Type</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Sent At</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($emailLogs as $log)
                        <tr wire:key="email-{{ $log->id }}">
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-400 to-purple-400 flex items-center justify-center text-white font-semibold text-sm">
                                        {{ strtoupper(substr(optional($log->client)->name ?: 'U', 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">
                                            {{ optional($log->client)->name ?: 'Unknown' }}
                                        </div>
                                        <div class="text-sm text-gray-600">{{ $log->recipient_email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @php
                                    $typeStyles = [
                                        'reminder_5day' => 'bg-blue-100 text-blue-800',
                                        'reminder_1day' => 'bg-yellow-100 text-yellow-800',
                                        'attendance_based' => 'bg-purple-100 text-purple-800',
                                        'attendance_thank_you' => 'bg-green-100 text-green-800',
                                        'attendance_missed' => 'bg-red-100 text-red-800',
                                        'follow_up' => 'bg-indigo-100 text-indigo-800',
                                    ];
                                    $typeStyle = $typeStyles[$log->email_type] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="type-badge {{ $typeStyle }}">
                                    {{ str_replace('_', ' ', $log->email_type) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @php
                                    $statusClass = 'status-' . $log->status;
                                @endphp
                                <span class="status-badge {{ $statusClass }}">
                                    @if($log->status === 'sent')
                                        <flux:icon name="check" class="w-3 h-3" />
                                    @elseif($log->status === 'pending')
                                        <span class="inline-flex h-2 w-2 rounded-full bg-current animate-pulse"></span>
                                    @elseif($log->status === 'failed')
                                        <flux:icon name="x-mark" class="w-3 h-3" />
                                    @else
                                        <flux:icon name="no-symbol" class="w-3 h-3" />
                                    @endif
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>
                            <td class="text-center text-sm">
                                @if($log->sent_at)
                                    <div class="text-gray-900">{{ $log->sent_at->format('M j, Y') }}</div>
                                    <div class="text-xs text-gray-500">{{ $log->sent_at->format('g:i A') }}</div>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-2">
                                    @if($log->status === 'failed')
                                        <button wire:click="resendEmail({{ $log->id }})"
                                            wire:loading.attr="disabled"
                                            class="action-btn action-btn-primary flex items-center gap-1">
                                            <flux:icon name="arrow-path" class="w-3 h-3" />
                                            Resend
                                        </button>
                                    @endif
                                    @if($log->status === 'pending')
                                        <button wire:click="cancelEmail({{ $log->id }})"
                                            wire:loading.attr="disabled"
                                            class="action-btn action-btn-danger">
                                            Cancel
                                        </button>
                                    @endif
                                    @if($log->status === 'sent')
                                        <span class="text-xs text-emerald-600 font-medium flex items-center gap-1">
                                            <flux:icon name="check-circle" class="w-3 h-3" />
                                            Delivered
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                                    <flux:icon name="inbox" class="w-8 h-8 text-gray-400" />
                                </div>
                                <p class="text-gray-500 mb-4">No email records found</p>
                                <p class="text-sm text-gray-400">Emails will appear here once campaigns are processed</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($emailLogs->hasPages())
            <div class="mt-6 pt-6 border-t border-gray-200">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Showing <span class="font-medium">{{ $emailLogs->firstItem() }}</span>
                        to <span class="font-medium">{{ $emailLogs->lastItem() }}</span>
                        of <span class="font-medium">{{ $emailLogs->total() }}</span> results
                    </div>
                    <div>
                        {{ $emailLogs->links() }}
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>