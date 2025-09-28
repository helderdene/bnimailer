<?php

use App\Models\Event;
use App\Models\Client;
use App\Services\ParticipantService;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Response;

new class extends Component {
    use WithPagination;

    public Event $event;

    #[Url]
    public string $search = '';

    #[Url]
    public string $attendanceFilter = 'all';

    public array $selectedClients = [];
    public ?int $confirmingRemoval = null;
    public ?int $editingNotes = null;
    public string $noteText = '';

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    protected $listeners = ['clients-imported' => '$refresh'];

    public function updateAttendance(int $clientId, string $status, ParticipantService $service)
    {
        $client = Client::findOrFail($clientId);

        if ($client->event_id !== $this->event->id) {
            return;
        }

        $service->updateAttendance($client, $status);
        $this->dispatch('attendance-updated', clientId: $clientId);
    }

    public function bulkUpdateAttendance(string $status, ParticipantService $service)
    {
        if (empty($this->selectedClients)) {
            return;
        }

        $attendanceData = [
            'attended' => [],
            'did_not_attend' => [],
        ];

        if ($status === 'attended') {
            $attendanceData['attended'] = $this->selectedClients;
        } else {
            $attendanceData['did_not_attend'] = $this->selectedClients;
        }

        $service->bulkUpdateAttendance($this->event, $attendanceData);

        $this->selectedClients = [];
        $this->dispatch('bulk-attendance-updated');
    }

    public function confirmRemove(int $clientId)
    {
        $this->confirmingRemoval = $clientId;
    }

    public function removeParticipant(ParticipantService $service)
    {
        if (!$this->confirmingRemoval) {
            return;
        }

        $client = Client::findOrFail($this->confirmingRemoval);

        if ($client->event_id !== $this->event->id) {
            return;
        }

        $service->removeClient($client);

        $this->confirmingRemoval = null;
        $this->dispatch('participant-removed');
    }

    public function editNotes(int $clientId)
    {
        $client = Client::findOrFail($clientId);
        $this->editingNotes = $clientId;
        $this->noteText = $client->notes ?? '';
    }

    public function saveNotes(int $clientId)
    {
        $client = Client::findOrFail($clientId);

        if ($client->event_id !== $this->event->id) {
            return;
        }

        $client->update(['notes' => $this->noteText ?: null]);

        $this->editingNotes = null;
        $this->noteText = '';
    }

    public function exportCsv(ParticipantService $service)
    {
        $csv = $service->exportToCsv($this->event);
        $filename = "participants-{$this->event->id}.csv";

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function toggleSelectAll()
    {
        if (count($this->selectedClients) === $this->getParticipants()->count()) {
            $this->selectedClients = [];
        } else {
            $this->selectedClients = $this->getParticipants()->pluck('id')->toArray();
        }
    }

    protected function getParticipants()
    {
        $query = $this->event->clients()
            ->withCount([
                'emailJobs as emails_sent' => fn($q) => $q->where('status', 'sent'),
                'emailJobs as emails_pending' => fn($q) => $q->where('status', 'pending'),
            ]);

        // Apply search
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%");
            });
        }

        // Apply attendance filter
        if ($this->attendanceFilter !== 'all') {
            $query->where('attendance_status', $this->attendanceFilter);
        }

        return $query->orderBy('registration_date', 'desc')->paginate(20);
    }

    public function with(): array
    {
        // Calculate stats
        $attendanceStats = $this->event->clients()
            ->selectRaw('attendance_status, count(*) as count')
            ->groupBy('attendance_status')
            ->pluck('count', 'attendance_status');

        return [
            'participants' => $this->getParticipants(),
            'totalCount' => $this->event->registrationCount(),
            'maxParticipants' => $this->event->max_participants,
            'stats' => [
                'total' => $attendanceStats->sum(),
                'attended' => $attendanceStats->get('attended', 0),
                'did_not_attend' => $attendanceStats->get('did_not_attend', 0),
                'pending' => $attendanceStats->get('pending', 0),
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
        .participant-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .participant-table thead {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .participant-table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .participant-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .participant-table tbody tr:hover {
            background: #fafbfc;
        }

        .participant-table td {
            padding: 14px 16px;
            font-size: 14px;
        }

        /* Status Badge */
        .attendance-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .attendance-pending {
            background: rgba(251, 191, 36, 0.1);
            color: #d97706;
        }

        .attendance-attended {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .attendance-did-not-attend {
            background: rgba(239, 68, 68, 0.1);
            color: #b91c1c;
        }

        /* Email Stats */
        .email-stat {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }

        .email-sent {
            background: rgba(16, 185, 129, 0.08);
            color: #047857;
        }

        .email-pending {
            background: rgba(251, 191, 36, 0.08);
            color: #d97706;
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

            .participant-table {
                background: #1e293b;
            }

            .participant-table thead {
                background: linear-gradient(180deg, #334155 0%, #1e293b 100%);
            }

            .participant-table tbody tr:hover {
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
                    Event Participants
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">
                    {{ $event->name }} · {{ $event->event_date->format('F j, Y') }}
                </p>
            </div>
            <div class="flex gap-3">
                <livewire:clients.bulk-import :event="$event" />
                <button onclick="window.location.href='/events/{{ $event->id }}/register'"
                    class="px-4 py-2 bg-indigo-100 text-indigo-700 font-medium rounded-lg hover:bg-indigo-200 transition-all duration-200 flex items-center gap-2 text-sm">
                    <flux:icon name="user-plus" class="w-4 h-4" />
                    Add Single
                </button>
                <button onclick="window.location.href='/events/{{ $event->id }}/emails'"
                    class="px-4 py-2 bg-purple-100 text-purple-700 font-medium rounded-lg hover:bg-purple-200 transition-all duration-200 flex items-center gap-2 text-sm">
                    <flux:icon name="envelope" class="w-4 h-4" />
                    Email Status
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
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6 animate-slide-up" style="animation-delay: 0.1s;">
        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="users" class="w-5 h-5 text-indigo-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Total Registered</div>
                    @if($maxParticipants)
                        <div class="mt-2">
                            <div class="w-full h-1.5 bg-gray-200 rounded-full overflow-hidden">
                                <div class="h-full bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full transition-all duration-500"
                                     style="width: {{ min(100, ($stats['total'] / $maxParticipants) * 100) }}%">
                                </div>
                            </div>
                            <div class="text-xs text-gray-400 mt-1">{{ round(($stats['total'] / $maxParticipants) * 100) }}% full</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="stat-card">
            <div class="flex items-center justify-between gap-3">
                <div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center flex-shrink-0">
                    <flux:icon name="check-circle" class="w-5 h-5 text-emerald-600" />
                </div>
                <div class="text-right">
                    <div class="text-2xl font-bold text-emerald-600">{{ $stats['attended'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Attended</div>
                    @if($stats['total'] > 0)
                        <div class="text-xs text-gray-400 mt-1">
                            {{ round(($stats['attended'] / $stats['total']) * 100) }}% rate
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
                    <div class="text-2xl font-bold text-red-600">{{ $stats['did_not_attend'] }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Did Not Attend</div>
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
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.2s;">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Participant List</h2>
                <p class="text-xs text-gray-500 mt-1">Manage attendance and participant details</p>
            </div>
            <div class="flex gap-2">
                <button wire:click="exportCsv"
                    class="action-btn action-btn-secondary flex items-center gap-2">
                    <flux:icon name="arrow-down-tray" class="w-4 h-4" />
                    Export CSV
                </button>
                <button onclick="window.location.href='/events/{{ $event->id }}/register'"
                    class="action-btn action-btn-primary flex items-center gap-2">
                    <flux:icon name="user-plus" class="w-4 h-4" />
                    Register Client
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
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
            <select wire:model.live="attendanceFilter" class="modern-select">
                <option value="all">All Status</option>
                <option value="pending">Pending</option>
                <option value="attended">Attended</option>
                <option value="did_not_attend">Did Not Attend</option>
            </select>
        </div>

        <!-- Bulk Actions -->
        @if(count($selectedClients) > 0)
            <div class="mb-4 p-4 bg-blue-50 rounded-lg flex items-center justify-between animate-slide-up">
                <span class="text-sm font-medium text-blue-900">{{ count($selectedClients) }} selected</span>
                <div class="flex gap-2">
                    <button wire:click="bulkUpdateAttendance('attended')"
                        class="action-btn action-btn-secondary">
                        Mark Attended
                    </button>
                    <button wire:click="bulkUpdateAttendance('did_not_attend')"
                        class="action-btn action-btn-secondary">
                        Mark Did Not Attend
                    </button>
                </div>
            </div>
        @endif

        <!-- Participants Table -->
        <div class="overflow-x-auto">
            <table class="participant-table w-full">
                <thead>
                    <tr>
                        <th class="text-left w-12">
                            <input type="checkbox" wire:click="toggleSelectAll"
                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="text-left">Participant</th>
                        <th class="text-left">Contact</th>
                        <th class="text-center">Registration</th>
                        <th class="text-center">Attendance</th>
                        <th class="text-center">Emails</th>
                        <th class="text-left">Notes</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($participants as $participant)
                        <tr wire:key="participant-{{ $participant->id }}">
                            <td>
                                <input type="checkbox"
                                    wire:model="selectedClients"
                                    value="{{ $participant->id }}"
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            </td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-indigo-400 to-purple-400 flex items-center justify-center text-white font-semibold text-sm">
                                        {{ strtoupper(substr($participant->name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-medium text-gray-900">{{ $participant->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="text-sm text-gray-600">{{ $participant->email }}</div>
                            </td>
                            <td class="text-center">
                                <div class="text-sm text-gray-900">{{ $participant->registration_date->format('M j, Y') }}</div>
                                <div class="text-xs text-gray-500">{{ $participant->registration_date->format('g:i A') }}</div>
                            </td>
                            <td class="text-center">
                                <select wire:change="updateAttendance({{ $participant->id }}, $event.target.value)"
                                    class="attendance-badge attendance-{{ $participant->attendance_status }} border-0 cursor-pointer">
                                    <option value="pending" @selected($participant->attendance_status === 'pending')>Pending</option>
                                    <option value="attended" @selected($participant->attendance_status === 'attended')>Attended</option>
                                    <option value="did_not_attend" @selected($participant->attendance_status === 'did_not_attend')>Did Not Attend</option>
                                </select>
                            </td>
                            <td class="text-center">
                                <div class="flex justify-center gap-2">
                                    @if($participant->emails_sent > 0)
                                        <span class="email-stat email-sent">
                                            {{ $participant->emails_sent }} sent
                                        </span>
                                    @endif
                                    @if($participant->emails_pending > 0)
                                        <span class="email-stat email-pending">
                                            {{ $participant->emails_pending }} pending
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if($editingNotes === $participant->id)
                                    <div class="flex gap-1">
                                        <input wire:model="noteText"
                                               type="text"
                                               class="text-sm px-2 py-1 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        <button wire:click="saveNotes({{ $participant->id }})"
                                            class="text-xs px-2 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                                            Save
                                        </button>
                                    </div>
                                @else
                                    <span wire:click="editNotes({{ $participant->id }})"
                                          class="text-sm text-gray-600 cursor-pointer hover:text-indigo-600">
                                        {{ $participant->notes ?: 'Add note...' }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if($confirmingRemoval === $participant->id)
                                    <div class="flex justify-end gap-1">
                                        <button wire:click="removeParticipant"
                                            class="action-btn action-btn-danger text-xs">
                                            Confirm
                                        </button>
                                        <button wire:click="$set('confirmingRemoval', null)"
                                            class="action-btn action-btn-secondary text-xs">
                                            Cancel
                                        </button>
                                    </div>
                                @else
                                    <button wire:click="confirmRemove({{ $participant->id }})"
                                        class="text-sm text-gray-500 hover:text-red-600 transition-colors">
                                        <flux:icon name="trash" class="w-4 h-4" />
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                                    <flux:icon name="users" class="w-8 h-8 text-gray-400" />
                                </div>
                                <p class="text-gray-500 mb-4">No participants found</p>
                                <a href="/events/{{ $event->id }}/register"
                                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium">
                                    <flux:icon name="user-plus" class="w-4 h-4" />
                                    Register First Participant
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($participants->hasPages())
            <div class="mt-6 pt-6 border-t border-gray-200">
                {{ $participants->links() }}
            </div>
        @endif
    </div>
</div>