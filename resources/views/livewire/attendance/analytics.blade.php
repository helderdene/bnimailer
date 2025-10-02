<?php

use App\Services\AttendanceAnalyticsService;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new class extends Component {
    #[Url]
    public ?string $startDate = null;

    #[Url]
    public ?string $endDate = null;

    public array $overallMetrics = [];
    public $monthlyTrends;
    public $topEvents;
    public $lowestAttendanceEvents;
    public $topParticipants;
    public $dayOfWeekStats;
    public float $growthRate = 0;
    public array $chartData = [];
    public array $participantChartData = [];

    private AttendanceAnalyticsService $analyticsService;

    public function mount(): void
    {
        $this->analyticsService = app(AttendanceAnalyticsService::class);

        // Initialize date range to last 6 months if not set
        if (!$this->startDate) {
            $this->startDate = now()->subMonths(6)->format('Y-m-d');
        }
        if (!$this->endDate) {
            $this->endDate = now()->format('Y-m-d');
        }

        $this->loadAnalytics();
    }

    public function updatedStartDate(): void
    {
        $this->loadAnalytics();
    }

    public function updatedEndDate(): void
    {
        $this->loadAnalytics();
    }

    public function loadAnalytics(): void
    {
        $this->analyticsService = app(AttendanceAnalyticsService::class);

        // Load all analytics data
        $this->overallMetrics = $this->analyticsService->getOverallMetrics($this->startDate, $this->endDate);
        $this->monthlyTrends = $this->analyticsService->getMonthlyTrends($this->startDate, $this->endDate);
        $this->topEvents = $this->analyticsService->getTopEvents($this->startDate, $this->endDate);
        $this->lowestAttendanceEvents = $this->analyticsService->getLowestAttendanceEvents($this->startDate, $this->endDate);
        $this->topParticipants = $this->analyticsService->getTopParticipants();
        $this->dayOfWeekStats = $this->analyticsService->getAttendanceByDayOfWeek($this->startDate, $this->endDate);
        $this->growthRate = $this->analyticsService->getGrowthRate($this->startDate, $this->endDate);
        $this->chartData = $this->analyticsService->getChartData($this->startDate, $this->endDate);
        $this->participantChartData = $this->analyticsService->getParticipantTrendData($this->startDate, $this->endDate);

        $this->dispatch('analytics-updated');
    }

    public function refreshAnalytics(): void
    {
        $this->analyticsService = app(AttendanceAnalyticsService::class);
        $this->analyticsService->clearCache();
        $this->loadAnalytics();

        session()->flash('message', 'Analytics data refreshed successfully');
    }

    public function exportAnalytics(string $format): void
    {
        $this->dispatch('analytics-export-started', format: $format);

        // Export implementation will be in Task 3
        session()->flash('message', ucfirst($format) . ' export started');
    }

    public function with(): array
    {
        return [
            'overallMetrics' => $this->overallMetrics,
            'monthlyTrends' => $this->monthlyTrends,
            'topEvents' => $this->topEvents,
            'lowestAttendanceEvents' => $this->lowestAttendanceEvents,
            'topParticipants' => $this->topParticipants,
            'dayOfWeekStats' => $this->dayOfWeekStats,
            'growthRate' => $this->growthRate,
            'chartData' => $this->chartData,
            'participantChartData' => $this->participantChartData,
        ];
    }
}; ?>

<div x-data="analyticsCharts()">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Attendance Analytics</h1>
            <p class="mt-2 text-gray-600">Comprehensive insights into event attendance patterns</p>
        </div>

        <!-- Date Range Selector and Actions -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="startDate" class="block text-sm font-medium text-gray-700 mb-1">
                        Start Date
                    </label>
                    <flux:input
                        type="date"
                        id="startDate"
                        wire:model.live="startDate"
                        class="w-full"
                    />
                </div>

                <div>
                    <label for="endDate" class="block text-sm font-medium text-gray-700 mb-1">
                        End Date
                    </label>
                    <flux:input
                        type="date"
                        id="endDate"
                        wire:model.live="endDate"
                        class="w-full"
                    />
                </div>

                <div class="flex items-end gap-2">
                    <flux:button
                        variant="primary"
                        wire:click="refreshAnalytics"
                        wire:loading.attr="disabled"
                    >
                        <flux:icon name="arrow-path" class="w-4 h-4 mr-2" />
                        Refresh
                    </flux:button>

                    <flux:dropdown>
                        <flux:button variant="secondary">
                            <flux:icon name="arrow-down-tray" class="w-4 h-4 mr-2" />
                            Export
                        </flux:button>

                        <flux:menu>
                            <flux:menu.item wire:click="exportAnalytics('csv')">
                                Export as CSV
                            </flux:menu.item>
                            <flux:menu.item wire:click="exportAnalytics('pdf')">
                                Export as PDF
                            </flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>
        </div>

        @if(isset($overallMetrics['total_events']) && $overallMetrics['total_events'] > 0)
            <!-- Overall Metrics -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold text-gray-900 mb-4">Overall Metrics</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="text-sm font-medium text-gray-500">Total Events</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900">{{ $overallMetrics['total_events'] }}</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="text-sm font-medium text-gray-500">Total Participants</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($overallMetrics['total_participants']) }}</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="text-sm font-medium text-gray-500">Average Attendance Rate</div>
                        <div class="mt-2 text-3xl font-bold text-gray-900">{{ $overallMetrics['average_attendance_rate'] }}%</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="text-sm font-medium text-gray-500">Total Attended</div>
                        <div class="mt-2 text-3xl font-bold text-green-600">{{ number_format($overallMetrics['total_attended']) }}</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="text-sm font-medium text-gray-500">Growth Rate</div>
                        <div class="mt-2 text-3xl font-bold {{ $growthRate >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ $growthRate > 0 ? '+' : '' }}{{ $growthRate }}%
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Attendance Trends Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Attendance Trends</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="attendanceChart" wire:ignore></canvas>
                    </div>
                </div>

                <!-- Participant Trends Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Participant Trends</h3>
                    <div style="position: relative; height: 300px;">
                        <canvas id="participantChart" wire:ignore></canvas>
                    </div>
                </div>
            </div>

            <!-- Day of Week Analysis -->
            @if($dayOfWeekStats->count() > 0)
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">Attendance by Day of Week</h3>
                    <div class="grid grid-cols-7 gap-2">
                        @foreach($dayOfWeekStats as $day)
                            <div class="text-center">
                                <div class="text-sm text-gray-500">{{ substr($day->day_name, 0, 3) }}</div>
                                <div class="text-2xl font-bold text-gray-900">{{ round($day->avg_attendance_rate, 1) }}%</div>
                                <div class="text-xs text-gray-500">{{ $day->event_count }} events</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Tables Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Performing Events -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Top Performers</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Event</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Rate</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($topEvents->take(5) as $event)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ $event->event_name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                {{ number_format($event->attendance_rate, 1) }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Events Needing Attention -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Need Attention</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Event</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Rate</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($lowestAttendanceEvents->take(5) as $event)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ $event->event_name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                {{ number_format($event->attendance_rate, 1) }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Top Participants -->
            @if($topParticipants->count() > 0)
                <div class="bg-white rounded-lg shadow overflow-hidden mt-6">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">Most Engaged Participants</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Events Attended</th>
                                    <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Attendance Rate</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($topParticipants->take(10) as $participant)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                            {{ $participant->name }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $participant->email }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-900">
                                            {{ $participant->events_attended }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                {{ number_format($participant->personal_attendance_rate, 1) }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @else
            <!-- Empty State -->
            <div class="bg-white rounded-lg shadow p-12 text-center">
                <flux:icon name="chart-bar" class="w-16 h-16 mx-auto mb-4 text-gray-400" />
                <p class="text-lg font-medium text-gray-900">No analytics data available</p>
                <p class="mt-2 text-gray-500">There are no completed events in the selected date range</p>
            </div>
        @endif
    </div>

    <!-- Chart.js Script -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        function analyticsCharts() {
            return {
                attendanceChart: null,
                participantChart: null,

                init() {
                    this.initCharts();

                    // Listen for analytics updates
                    window.addEventListener('analytics-updated', () => {
                        this.updateCharts();
                    });
                },

                initCharts() {
                    // Attendance Trends Chart
                    const attendanceCtx = document.getElementById('attendanceChart');
                    if (attendanceCtx) {
                        this.attendanceChart = new Chart(attendanceCtx, {
                            type: 'line',
                            data: @json($chartData ?? []),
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
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Attendance Rate (%)'
                                        }
                                    },
                                    y1: {
                                        beginAtZero: true,
                                        position: 'right',
                                        title: {
                                            display: true,
                                            text: 'Total Events'
                                        },
                                        grid: {
                                            drawOnChartArea: false
                                        }
                                    }
                                }
                            }
                        });
                    }

                    // Participant Trends Chart
                    const participantCtx = document.getElementById('participantChart');
                    if (participantCtx) {
                        this.participantChart = new Chart(participantCtx, {
                            type: 'line',
                            data: @json($participantChartData ?? []),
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
                                        beginAtZero: true,
                                        title: {
                                            display: true,
                                            text: 'Number of Participants'
                                        }
                                    }
                                }
                            }
                        });
                    }
                },

                updateCharts() {
                    // Re-fetch data and update charts
                    setTimeout(() => {
                        if (this.attendanceChart) {
                            this.attendanceChart.data = @json($chartData ?? []);
                            this.attendanceChart.update();
                        }

                        if (this.participantChart) {
                            this.participantChart.data = @json($participantChartData ?? []);
                            this.participantChart.update();
                        }
                    }, 100);
                }
            }
        }
    </script>
</div>