<?php

use App\Models\EmailLog;
use App\Models\Event;
use App\Models\Client;
use App\Models\EmailCampaign;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Carbon\Carbon;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $typeFilter = '';
    public ?int $eventFilter = null;
    public ?int $campaignFilter = null;
    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public int $perPage = 25;

    public function with(): array
    {
        $query = EmailLog::with(['client', 'event', 'campaign']);

        // Search by recipient email
        if ($this->search) {
            $query->where('recipient_email', 'like', '%' . $this->search . '%');
        }

        // Filter by status
        if ($this->statusFilter) {
            $query->where('status', $this->statusFilter);
        }

        // Filter by email type
        if ($this->typeFilter) {
            $query->where('email_type', $this->typeFilter);
        }

        // Filter by event
        if ($this->eventFilter) {
            $query->where('event_id', $this->eventFilter);
        }

        // Filter by campaign
        if ($this->campaignFilter) {
            $query->where('campaign_id', $this->campaignFilter);
        }

        // Filter by date range
        if ($this->dateFrom) {
            $query->where('created_at', '>=', Carbon::parse($this->dateFrom));
        }

        if ($this->dateTo) {
            $query->where('created_at', '<=', Carbon::parse($this->dateTo)->endOfDay());
        }

        // Statistics for current filter
        $stats = $this->calculateStats(clone $query);

        return [
            'logs' => $query->orderBy('created_at', 'desc')->paginate($this->perPage),
            'events' => Event::orderBy('event_date', 'desc')->limit(20)->get(),
            'campaigns' => EmailCampaign::orderBy('scheduled_at', 'desc')->limit(20)->get(),
            'stats' => $stats,
        ];
    }

    protected function calculateStats($query): array
    {
        return [
            'total_sent' => (clone $query)->where('status', 'sent')->count(),
            'total_failed' => (clone $query)->where('status', 'failed')->count(),
            'total_pending' => (clone $query)->where('status', 'pending')->count(),
            'total_bounced' => (clone $query)->where('status', 'bounced')->count(),
        ];
    }

    public function retryEmail(int $logId): void
    {
        $log = EmailLog::find($logId);

        if (!$log || !$log->isRetryable()) {
            session()->flash('error', 'Email cannot be retried.');
            return;
        }

        try {
            $log->update(['status' => 'pending', 'retry_count' => $log->retry_count + 1]);

            // Dispatch the appropriate job based on email type
            $this->dispatchEmailJob($log);

            session()->flash('success', 'Email queued for retry.');
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to retry email: ' . $e->getMessage());
        }
    }

    protected function dispatchEmailJob(EmailLog $log): void
    {
        $campaign = $log->campaign;
        if (!$campaign) {
            return;
        }

        $job = match ($campaign->campaign_type) {
            'reminder_5day', 'reminder_1day' => new \App\Jobs\Emails\ReminderEmailJob($log),
            'attendance_based' => new \App\Jobs\Emails\AttendanceBasedEmailJob($log),
            'follow_up' => new \App\Jobs\Emails\FollowUpEmailJob($log),
            default => null,
        };

        if ($job) {
            dispatch($job);
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'typeFilter', 'eventFilter', 'campaignFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }
}; ?>

<div class="space-y-6 p-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Email Delivery Logs</h1>
        <p class="text-gray-600 mt-1">Track and monitor email deliveries</p>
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

    <!-- Statistics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-600">Sent</p>
            <p class="text-2xl font-bold text-green-600">{{ $stats['total_sent'] }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-600">Failed</p>
            <p class="text-2xl font-bold text-red-600">{{ $stats['total_failed'] }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-600">Pending</p>
            <p class="text-2xl font-bold text-yellow-600">{{ $stats['total_pending'] }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-4">
            <p class="text-sm text-gray-600">Bounced</p>
            <p class="text-2xl font-bold text-gray-600">{{ $stats['total_bounced'] }}</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="md:col-span-3">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search by email address..."
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select wire:model.live="statusFilter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                    <option value="bounced">Bounced</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Email Type</label>
                <select wire:model.live="typeFilter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Types</option>
                    <option value="reminder_5day">5-Day Reminder</option>
                    <option value="reminder_1day">1-Day Reminder</option>
                    <option value="attendance_thank_you">Thank You</option>
                    <option value="attendance_missed">Missed Event</option>
                    <option value="follow_up">Follow Up</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Event</label>
                <select wire:model.live="eventFilter" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Events</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}">{{ $event->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">From Date</label>
                <input
                    type="date"
                    wire:model.live="dateFrom"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">To Date</label>
                <input
                    type="date"
                    wire:model.live="dateTo"
                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                />
            </div>

            <div class="flex items-end">
                <button
                    wire:click="clearFilters"
                    class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600"
                >
                    Clear Filters
                </button>
            </div>
        </div>
    </div>

    <!-- Email Logs Table -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Recipient</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Event</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sent At</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Retries</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="font-medium">{{ $log->recipient_email }}</p>
                                @if($log->client)
                                    <p class="text-sm text-gray-600">{{ $log->client->name }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ str_replace('_', ' ', $log->email_type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @php
                                $statusColors = [
                                    'sent' => 'bg-green-100 text-green-800',
                                    'failed' => 'bg-red-100 text-red-800',
                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                    'bounced' => 'bg-gray-100 text-gray-800',
                                    'cancelled' => 'bg-gray-100 text-gray-800',
                                ];
                                $statusColor = $statusColors[$log->status] ?? 'bg-gray-100 text-gray-800';
                            @endphp
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $statusColor }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($log->event)
                                <p class="text-sm">{{ $log->event->name }}</p>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($log->sent_at)
                                <p class="text-sm">{{ $log->sent_at->format('M d, Y') }}</p>
                                <p class="text-xs text-gray-600">{{ $log->sent_at->format('H:i:s') }}</p>
                            @elseif($log->status === 'failed' && $log->updated_at)
                                <p class="text-sm text-red-600">Failed: {{ $log->updated_at->format('M d H:i') }}</p>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($log->retry_count > 0)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                    {{ $log->retry_count }}
                                </span>
                            @else
                                <span class="text-gray-400">0</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            @if($log->status === 'failed' && $log->isRetryable())
                                <button
                                    wire:click="retryEmail({{ $log->id }})"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1 bg-yellow-600 text-white rounded hover:bg-yellow-700"
                                >
                                    Retry
                                </button>
                            @else
                                <button
                                    disabled
                                    class="px-3 py-1 bg-gray-400 text-white rounded cursor-not-allowed"
                                >
                                    View
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            No email logs found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="p-4">
            {{ $logs->links() }}
        </div>
    </div>
</div>