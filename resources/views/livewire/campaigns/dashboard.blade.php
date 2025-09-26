<?php

use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Models\Event;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $statusFilter = '';
    public string $typeFilter = '';
    public ?int $eventFilter = null;

    public function with(): array
    {
        // Calculate statistics
        $statistics = [
            'total_campaigns' => EmailCampaign::count(),
            'scheduled' => EmailCampaign::where('status', 'scheduled')->count(),
            'processing' => EmailCampaign::where('status', 'processing')->count(),
            'completed' => EmailCampaign::where('status', 'completed')->count(),
            'emails_sent' => EmailLog::where('status', 'sent')->count(),
            'emails_pending' => EmailLog::where('status', 'pending')->count(),
            'emails_failed' => EmailLog::where('status', 'failed')->count(),
            'delivery_rate' => $this->calculateDeliveryRate(),
        ];

        // Build campaigns query
        $query = EmailCampaign::with(['event', 'emailLogs'])
            ->withCount([
                'emailLogs as total_emails',
                'emailLogs as emails_sent' => function ($query) {
                    $query->where('status', 'sent');
                },
                'emailLogs as emails_failed' => function ($query) {
                    $query->where('status', 'failed');
                },
                'emailLogs as emails_pending' => function ($query) {
                    $query->where('status', 'pending');
                },
            ]);

        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        if ($this->typeFilter) {
            $query->where('campaign_type', $this->typeFilter);
        }

        if ($this->eventFilter) {
            $query->where('event_id', $this->eventFilter);
        }

        return [
            'campaigns' => $query->orderBy('scheduled_at', 'desc')->paginate(10),
            'events' => Event::active()->orderBy('event_date', 'desc')->get(),
            'statistics' => $statistics,
        ];
    }

    protected function calculateDeliveryRate(): float
    {
        $total = EmailLog::whereIn('status', ['sent', 'failed'])->count();
        if ($total === 0) {
            return 0;
        }

        $sent = EmailLog::where('status', 'sent')->count();
        return round(($sent / $total) * 100, 1);
    }

    public function processCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::find($campaignId);

        if (!$campaign || !in_array($campaign->status, ['scheduled', 'failed'])) {
            session()->flash('error', 'Campaign cannot be processed.');
            return;
        }

        try {
            app(\App\Services\EmailCampaignService::class)->processCampaign($campaign);
            session()->flash('success', 'Campaign processing initiated.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to process campaign: ' . $e->getMessage());
        }
    }

    public function cancelCampaign(int $campaignId): void
    {
        $campaign = EmailCampaign::find($campaignId);

        if (!$campaign || $campaign->status !== 'scheduled') {
            session()->flash('error', 'Only scheduled campaigns can be cancelled.');
            return;
        }

        $campaign->cancel();
        session()->flash('success', 'Campaign cancelled successfully.');
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedEventFilter(): void
    {
        $this->resetPage();
    }
}; ?>

<div>
    <!-- Page Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Email Campaign Dashboard</h1>
        <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">Manage and monitor your automated email campaigns</p>
    </div>

    <!-- Alerts -->
    @if (session('success'))
        <div class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-800 dark:bg-green-900/20 dark:text-green-400" role="alert">
            <svg class="inline mr-2 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-lg bg-red-50 p-4 text-sm text-red-800 dark:bg-red-900/20 dark:text-red-400" role="alert">
            <svg class="inline mr-2 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    <!-- Statistics Cards -->
    <div class="mb-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Total Campaigns Card -->
        <div class="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-800">
            <div class="p-6">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Campaigns</p>
                        <p class="mt-2 text-3xl font-semibold text-gray-900 dark:text-white">{{ $statistics['total_campaigns'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900/20">
                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Scheduled Card -->
        <div class="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-800">
            <div class="p-6">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Scheduled</p>
                        <p class="mt-2 text-3xl font-semibold text-yellow-600 dark:text-yellow-400">{{ $statistics['scheduled'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-full bg-yellow-100 p-3 dark:bg-yellow-900/20">
                        <svg class="h-6 w-6 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Emails Sent Card -->
        <div class="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-800">
            <div class="p-6">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Emails Sent</p>
                        <p class="mt-2 text-3xl font-semibold text-green-600 dark:text-green-400">{{ $statistics['emails_sent'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-full bg-green-100 p-3 dark:bg-green-900/20">
                        <svg class="h-6 w-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delivery Rate Card -->
        <div class="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-800">
            <div class="p-6">
                <div class="flex items-center">
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Delivery Rate</p>
                        <p class="mt-2 text-3xl font-semibold text-blue-600 dark:text-blue-400">{{ $statistics['delivery_rate'] ?? 0 }}%</p>
                    </div>
                    <div class="rounded-full bg-blue-100 p-3 dark:bg-blue-900/20">
                        <svg class="h-6 w-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="mb-6 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
        <h2 class="mb-4 text-lg font-semibold text-gray-900 dark:text-white">Filters</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label for="status-filter" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                <select wire:model.live="statusFilter" id="status-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">All Statuses</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="processing">Processing</option>
                    <option value="completed">Completed</option>
                    <option value="failed">Failed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <div>
                <label for="type-filter" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Campaign Type</label>
                <select wire:model.live="typeFilter" id="type-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">All Types</option>
                    <option value="reminder_5day">5-Day Reminder</option>
                    <option value="reminder_1day">1-Day Reminder</option>
                    <option value="attendance_based">Attendance Based</option>
                    <option value="follow_up">Follow Up</option>
                </select>
            </div>

            <div>
                <label for="event-filter" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Event</label>
                <select wire:model.live="eventFilter" id="event-filter" class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    <option value="">All Events</option>
                    @foreach ($events ?? [] as $event)
                        <option value="{{ $event->id }}">{{ $event->name }} - {{ $event->event_date->format('M d, Y') }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Campaigns Table -->
    <div class="overflow-hidden rounded-lg bg-white shadow dark:bg-gray-800">
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Campaigns</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-900/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Campaign</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Event</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Scheduled</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Progress</th>
                        <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800">
                    @forelse ($campaigns ?? [] as $campaign)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="whitespace-nowrap px-6 py-4">
                                <div>
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">#{{ $campaign->id }}</div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $campaign->total_emails }} emails</div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="text-sm text-gray-900 dark:text-white">
                                    {{ $campaign->event->name ?? '-' }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @php
                                    $typeStyles = [
                                        'reminder_5day' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                        'reminder_1day' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                        'attendance_based' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                        'follow_up' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                    ];
                                    $typeStyle = $typeStyles[$campaign->campaign_type] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400';
                                @endphp
                                <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $typeStyle }}">
                                    {{ str_replace('_', ' ', $campaign->campaign_type) }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @php
                                    $statusStyles = [
                                        'scheduled' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                        'processing' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                        'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                        'failed' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                        'cancelled' => 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400',
                                    ];
                                    $statusStyle = $statusStyles[$campaign->status] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400';
                                @endphp
                                <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5 {{ $statusStyle }}">
                                    {{ $campaign->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                {{ $campaign->scheduled_at ? $campaign->scheduled_at->format('M d, Y H:i') : '-' }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4">
                                <div class="flex items-center">
                                    @php
                                        $progress = $campaign->total_emails > 0
                                            ? round(($campaign->emails_sent / $campaign->total_emails) * 100)
                                            : 0;
                                    @endphp
                                    <div class="mr-2 flex-1">
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                            <div class="h-2 rounded-full bg-green-500" style="width: {{ $progress }}%"></div>
                                        </div>
                                    </div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">{{ $progress }}%</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-sm">
                                <div class="flex space-x-2">
                                    @if($campaign->status === 'scheduled')
                                        <button
                                            wire:click="processCampaign({{ $campaign->id }})"
                                            wire:loading.attr="disabled"
                                            class="rounded-md bg-blue-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50 dark:focus:ring-offset-gray-800"
                                        >
                                            Process
                                        </button>
                                        <button
                                            wire:click="cancelCampaign({{ $campaign->id }})"
                                            wire:loading.attr="disabled"
                                            class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:opacity-50 dark:focus:ring-offset-gray-800"
                                        >
                                            Cancel
                                        </button>
                                    @elseif($campaign->status === 'failed')
                                        <button
                                            wire:click="processCampaign({{ $campaign->id }})"
                                            wire:loading.attr="disabled"
                                            class="rounded-md bg-yellow-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 disabled:opacity-50 dark:focus:ring-offset-gray-800"
                                        >
                                            Retry
                                        </button>
                                    @else
                                        <button
                                            disabled
                                            class="cursor-not-allowed rounded-md bg-gray-400 px-3 py-1.5 text-xs font-medium text-white opacity-50"
                                        >
                                            View
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center">
                                    <svg class="mb-4 h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                    </svg>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">No campaigns found</p>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Get started by creating your first email campaign</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($campaigns) && $campaigns && $campaigns->hasPages())
            <div class="border-t border-gray-200 px-6 py-4 dark:border-gray-700">
                {{ $campaigns->links() }}
            </div>
        @endif
    </div>
</div>