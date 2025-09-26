<?php

use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public ?string $startDate = null;

    #[Url]
    public ?string $endDate = null;

    #[Url]
    public string $sortBy = 'event_date';

    #[Url]
    public string $sortDirection = 'desc';

    public function mount(): void
    {
        // Initialize date range to include last 6 months if not set
        if (!$this->startDate) {
            $this->startDate = now()->subMonths(6)->format('Y-m-d');
        }
        if (!$this->endDate) {
            $this->endDate = now()->format('Y-m-d');
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $column): void
    {
        // Validate column name
        $validColumns = ['name', 'event_date', 'total_attendees', 'attendance_rate'];
        if (!in_array($column, $validColumns)) {
            $this->addError('sort', 'Unable to sort by that column');
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function with(): array
    {
        $query = DB::table('attendance_statistics')
            ->where('status', 'completed');

        // Apply search filter
        if ($this->search) {
            $query->where('event_name', 'like', '%' . $this->search . '%');
        }

        // Apply date range filter
        if ($this->startDate) {
            $query->where('event_date', '>=', $this->startDate);
        }
        if ($this->endDate) {
            $query->where('event_date', '<=', $this->endDate);
        }

        // Apply sorting
        $sortColumn = match ($this->sortBy) {
            'name' => 'event_name',
            'event_date' => 'event_date',
            'total_attendees' => 'attended_count',
            'attendance_rate' => 'attendance_rate',
            default => 'event_date',
        };

        $events = $query->orderBy($sortColumn, $this->sortDirection)
            ->paginate(25);

        // Calculate overall statistics
        $totalEvents = $query->count();
        $avgAttendanceRate = $query->avg('attendance_rate');

        return [
            'events' => $events,
            'totalEvents' => $totalEvents,
            'avgAttendanceRate' => round($avgAttendanceRate ?? 0, 1),
        ];
    }

    public function exportCsv(): void
    {
        $this->dispatch('export-started', type: 'csv');

        // TODO: Implement CSV export in later task
        session()->flash('message', 'CSV export feature coming soon');
    }

    public function exportPdf(): void
    {
        $this->dispatch('export-started', type: 'pdf');

        // TODO: Implement PDF export in later task
        session()->flash('message', 'PDF export feature coming soon');
    }
}; ?>

<div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Attendance History</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-400">View and analyze past event attendance records</p>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Events</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $totalEvents }}</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Average Attendance</div>
                <div class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{{ $avgAttendanceRate }}%</div>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Date Range</div>
                <div class="mt-2 text-sm text-gray-900 dark:text-white">
                    {{ \Carbon\Carbon::parse($startDate)->format('M d, Y') }} -
                    {{ \Carbon\Carbon::parse($endDate)->format('M d, Y') }}
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Search Events
                    </label>
                    <flux:input
                        type="text"
                        id="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by event name..."
                        class="w-full"
                    />
                </div>

                <div>
                    <label for="startDate" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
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
                    <label for="endDate" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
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
                        wire:click="exportCsv"
                        class="flex-1"
                    >
                        <flux:icon name="arrow-down-tray" class="w-4 h-4 mr-2" />
                        Export CSV
                    </flux:button>
                    <flux:button
                        variant="secondary"
                        wire:click="exportPdf"
                        class="flex-1"
                    >
                        <flux:icon name="document-text" class="w-4 h-4 mr-2" />
                        Export PDF
                    </flux:button>
                </div>
            </div>
        </div>

        <!-- Loading State -->
        <div wire:loading.flex wire:target="search,startDate,endDate,sortBy" class="justify-center p-8">
            <div class="text-gray-500 dark:text-gray-400">
                <flux:icon name="arrow-path" class="w-6 h-6 animate-spin inline mr-2" />
                Loading attendance history...
            </div>
        </div>

        <!-- Table -->
        <div wire:loading.remove wire:target="search,startDate,endDate,sortBy" class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            @if($events->count() > 0)
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left">
                                <button
                                    wire:click="sortBy('name')"
                                    class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider inline-flex items-center hover:text-gray-700 dark:hover:text-gray-100"
                                >
                                    Event Name
                                    @if($sortBy === 'name')
                                        <flux:icon
                                            name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"
                                            class="w-4 h-4 ml-1"
                                        />
                                    @endif
                                </button>
                            </th>
                            <th class="px-6 py-3 text-left">
                                <button
                                    wire:click="sortBy('event_date')"
                                    class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider inline-flex items-center hover:text-gray-700 dark:hover:text-gray-100"
                                >
                                    Date
                                    @if($sortBy === 'event_date')
                                        <flux:icon
                                            name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"
                                            class="w-4 h-4 ml-1"
                                        />
                                    @endif
                                </button>
                            </th>
                            <th class="px-6 py-3 text-left">
                                <button
                                    wire:click="sortBy('total_attendees')"
                                    class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider inline-flex items-center hover:text-gray-700 dark:hover:text-gray-100"
                                >
                                    Total Attendees
                                    @if($sortBy === 'total_attendees')
                                        <flux:icon
                                            name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"
                                            class="w-4 h-4 ml-1"
                                        />
                                    @endif
                                </button>
                            </th>
                            <th class="px-6 py-3 text-left">
                                <button
                                    wire:click="sortBy('attendance_rate')"
                                    class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider inline-flex items-center hover:text-gray-700 dark:hover:text-gray-100"
                                >
                                    Attendance Rate
                                    @if($sortBy === 'attendance_rate')
                                        <flux:icon
                                            name="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}"
                                            class="w-4 h-4 ml-1"
                                        />
                                    @endif
                                </button>
                            </th>
                            <th class="px-6 py-3 text-left">
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                    Breakdown
                                </span>
                            </th>
                            <th class="px-6 py-3 text-right">
                                <span class="text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                    Actions
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($events as $event)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $event->event_name }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($event->event_date)->format('M d, Y') }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900 dark:text-white">
                                        {{ $event->attended_count }} / {{ $event->total_participants }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ number_format($event->attendance_rate, 1) }}%
                                        </div>
                                        <div class="ml-2 w-16 bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                                            <div
                                                class="h-2 rounded-full {{ $event->attendance_rate >= 80 ? 'bg-green-500' : ($event->attendance_rate >= 60 ? 'bg-yellow-500' : 'bg-red-500') }}"
                                                style="width: {{ min($event->attendance_rate, 100) }}%"
                                            ></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <div>Attended: {{ $event->attended_count }}</div>
                                    <div>Did not attend: {{ $event->did_not_attend_count }}</div>
                                    @if($event->pending_count > 0)
                                        <div>Pending: {{ $event->pending_count }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a
                                        href="/events/{{ $event->event_id }}"
                                        class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300"
                                    >
                                        View Details
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <!-- Pagination -->
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    {{ $events->links() }}
                </div>
            @else
                <div class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                    <flux:icon name="clipboard-document-list" class="w-12 h-12 mx-auto mb-4 text-gray-400" />
                    <p class="text-lg font-medium">No attendance history found</p>
                    <p class="mt-2">Try adjusting your search filters or date range</p>
                </div>
            @endif
        </div>
    </div>
</div>