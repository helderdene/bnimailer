<?php

use App\Services\EmailAnalyticsService;
use App\Models\Event;
use App\Models\EmailLog;
use Carbon\Carbon;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $dateRange = '30';
    public $selectedEvent = null;
    public $selectedType = null;
    public $statistics = [];
    public $chartData = [];
    public $recentEmails = [];
    public $topPerformers = [];

    public function mount()
    {
        $this->loadAnalytics();
    }

    public function loadAnalytics()
    {
        $analyticsService = new EmailAnalyticsService();

        $startDate = match($this->dateRange) {
            '7' => now()->subDays(7),
            '30' => now()->subDays(30),
            '90' => now()->subDays(90),
            '365' => now()->subYear(),
            default => now()->subDays(30),
        };

        $filters = [
            'start_date' => $startDate,
            'end_date' => now(),
        ];

        if ($this->selectedEvent) {
            $filters['event_id'] = $this->selectedEvent;
        }

        if ($this->selectedType) {
            $filters['email_type'] = $this->selectedType;
        }

        $report = $analyticsService->generateReport($filters);
        $globalStats = $analyticsService->getGlobalStatistics($startDate, now());

        $this->statistics = $report['statistics'];
        $this->chartData = $this->prepareChartData($report['daily_breakdown']);
        $this->topPerformers = $globalStats['top_performing'] ?? [];

        // Get recent emails
        $query = EmailLog::with(['event', 'client'])
            ->where('sent_at', '>=', $startDate)
            ->orderBy('sent_at', 'desc');

        if ($this->selectedEvent) {
            $query->where('event_id', $this->selectedEvent);
        }

        if ($this->selectedType) {
            $query->where('email_type', $this->selectedType);
        }

        $this->recentEmails = $query->take(10)->get();
    }

    private function prepareChartData($dailyBreakdown)
    {
        return [
            'labels' => collect($dailyBreakdown)->pluck('date')->map(fn($date) => Carbon::parse($date)->format('M d'))->toArray(),
            'sent' => collect($dailyBreakdown)->pluck('sent')->toArray(),
            'delivered' => collect($dailyBreakdown)->pluck('delivered')->toArray(),
            'opened' => collect($dailyBreakdown)->pluck('opened')->toArray(),
            'clicked' => collect($dailyBreakdown)->pluck('clicked')->toArray(),
        ];
    }

    public function updatedDateRange()
    {
        $this->loadAnalytics();
    }

    public function updatedSelectedEvent()
    {
        $this->loadAnalytics();
    }

    public function updatedSelectedType()
    {
        $this->loadAnalytics();
    }

    public function with(): array
    {
        return [
            'events' => Event::orderBy('event_date', 'desc')->limit(50)->get(),
            'emailTypes' => [
                'reminder' => 'Reminders',
                'follow_up' => 'Follow-ups',
                'welcome' => 'Welcome Emails',
                'cancellation' => 'Cancellations',
            ],
        ];
    }

    public function exportReport()
    {
        $analyticsService = new EmailAnalyticsService();

        $startDate = match($this->dateRange) {
            '7' => now()->subDays(7),
            '30' => now()->subDays(30),
            '90' => now()->subDays(90),
            '365' => now()->subYear(),
            default => now()->subDays(30),
        };

        $report = $analyticsService->generateReport([
            'start_date' => $startDate,
            'end_date' => now(),
            'event_id' => $this->selectedEvent,
            'email_type' => $this->selectedType,
        ]);

        $csv = $this->generateCSV($report);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="email-analytics-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }

    private function generateCSV($report)
    {
        $output = "Email Analytics Report\n";
        $output .= "Generated: " . now()->format('Y-m-d H:i:s') . "\n";
        $output .= "Period: {$report['filters']['start_date']} to {$report['filters']['end_date']}\n\n";

        $output .= "Summary Statistics\n";
        $output .= "Metric,Value\n";
        foreach ($report['statistics'] as $key => $value) {
            $label = str_replace('_', ' ', ucfirst($key));
            $output .= "{$label},{$value}\n";
        }

        $output .= "\nDaily Breakdown\n";
        $output .= "Date,Sent,Delivered,Opened,Clicked\n";
        foreach ($report['daily_breakdown'] as $day) {
            $output .= "{$day['date']},{$day['sent']},{$day['delivered']},{$day['opened']},{$day['clicked']}\n";
        }

        return $output;
    }
}; ?>

<div>
    <div class="mb-6">
        <h2 class="text-2xl font-bold text-gray-900">Email Analytics Dashboard</h2>
        <p class="text-gray-600">Monitor email campaign performance and engagement metrics</p>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-lg shadow p-4 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date Range</label>
                <select wire:model.live="dateRange" class="w-full border-gray-300 rounded-md">
                    <option value="7">Last 7 days</option>
                    <option value="30">Last 30 days</option>
                    <option value="90">Last 90 days</option>
                    <option value="365">Last year</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Event</label>
                <select wire:model.live="selectedEvent" class="w-full border-gray-300 rounded-md">
                    <option value="">All Events</option>
                    @foreach($events as $event)
                        <option value="{{ $event->id }}">{{ $event->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Type</label>
                <select wire:model.live="selectedType" class="w-full border-gray-300 rounded-md">
                    <option value="">All Types</option>
                    @foreach($emailTypes as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end">
                <button wire:click="exportReport" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                    Export Report
                </button>
            </div>
        </div>
    </div>

    <!-- Key Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Sent</p>
                    <p class="text-2xl font-bold text-gray-900">{{ number_format($statistics['total_sent'] ?? 0) }}</p>
                </div>
                <div class="p-3 bg-blue-100 rounded-full">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
            <p class="mt-2 text-sm text-gray-600">
                {{ $statistics['unique_recipients'] ?? 0 }} unique recipients
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Delivery Rate</p>
                    <p class="text-2xl font-bold text-green-600">{{ $statistics['delivery_rate'] ?? 0 }}%</p>
                </div>
                <div class="p-3 bg-green-100 rounded-full">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
            <p class="mt-2 text-sm text-gray-600">
                {{ number_format($statistics['delivered'] ?? 0) }} delivered
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Open Rate</p>
                    <p class="text-2xl font-bold text-purple-600">{{ $statistics['open_rate'] ?? 0 }}%</p>
                </div>
                <div class="p-3 bg-purple-100 rounded-full">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                </div>
            </div>
            <p class="mt-2 text-sm text-gray-600">
                {{ number_format($statistics['opened'] ?? 0) }} opened
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Click Rate</p>
                    <p class="text-2xl font-bold text-indigo-600">{{ $statistics['click_rate'] ?? 0 }}%</p>
                </div>
                <div class="p-3 bg-indigo-100 rounded-full">
                    <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2z"></path>
                    </svg>
                </div>
            </div>
            <p class="mt-2 text-sm text-gray-600">
                {{ number_format($statistics['clicked'] ?? 0) }} clicked
            </p>
        </div>
    </div>

    <!-- Email Activity Chart -->
    <div class="bg-white rounded-lg shadow p-6 mb-6">
        <h3 class="text-lg font-semibold mb-4">Email Activity Trend</h3>
        <div id="email-activity-chart" style="height: 300px;">
            <canvas id="activityChart"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Emails -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-semibold">Recent Emails</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Recipient</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Sent</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($recentEmails as $email)
                            <tr>
                                <td class="px-4 py-2">
                                    <div class="text-sm">
                                        <div class="font-medium">{{ $email->client?->name ?? 'Unknown' }}</div>
                                        <div class="text-gray-500">{{ Str::limit($email->subject, 30) }}</div>
                                    </div>
                                </td>
                                <td class="px-4 py-2">
                                    <span class="text-xs px-2 py-1 bg-gray-100 text-gray-700 rounded">
                                        {{ $email->email_type }}
                                    </span>
                                </td>
                                <td class="px-4 py-2">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs px-2 py-1 rounded
                                            {{ $email->status === 'delivered' ? 'bg-green-100 text-green-700' :
                                               ($email->status === 'failed' ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700') }}">
                                            {{ $email->status }}
                                        </span>
                                        @if($email->opened_at)
                                            <span class="text-xs text-purple-600">Opened</span>
                                        @endif
                                        @if($email->clicked_at)
                                            <span class="text-xs text-indigo-600">Clicked</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-600">
                                    {{ $email->sent_at?->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                    No emails found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Performing Emails -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b">
                <h3 class="text-lg font-semibold">Top Performing Emails</h3>
            </div>
            <div class="p-6">
                @forelse($topPerformers as $performer)
                    <div class="mb-4 pb-4 border-b last:border-0">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex-1">
                                <p class="text-sm font-medium">{{ Str::limit($performer['subject'], 50) }}</p>
                                <p class="text-xs text-gray-500">{{ $performer['type'] }} • {{ Carbon::parse($performer['sent_at'])->format('M d, Y') }}</p>
                            </div>
                        </div>
                        <div class="flex gap-4 text-xs">
                            <span class="text-purple-600">
                                <strong>{{ $performer['open_count'] }}</strong> opens
                            </span>
                            <span class="text-indigo-600">
                                <strong>{{ $performer['click_count'] }}</strong> clicks
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500 text-center">No data available</p>
                @endforelse
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('livewire:navigated', () => {
            const ctx = document.getElementById('activityChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: @json($chartData['labels'] ?? []),
                        datasets: [
                            {
                                label: 'Sent',
                                data: @json($chartData['sent'] ?? []),
                                borderColor: 'rgb(59, 130, 246)',
                                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                tension: 0.3
                            },
                            {
                                label: 'Delivered',
                                data: @json($chartData['delivered'] ?? []),
                                borderColor: 'rgb(34, 197, 94)',
                                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                                tension: 0.3
                            },
                            {
                                label: 'Opened',
                                data: @json($chartData['opened'] ?? []),
                                borderColor: 'rgb(168, 85, 247)',
                                backgroundColor: 'rgba(168, 85, 247, 0.1)',
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endpush
</div>