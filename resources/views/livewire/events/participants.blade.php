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
        return [
            'participants' => $this->getParticipants(),
            'totalCount' => $this->event->registrationCount(),
            'maxParticipants' => $this->event->max_participants,
        ];
    }
}; ?>

<div>
    <flux:card>
        <flux:card.header>
            <div class="flex items-center justify-between">
                <div>
                    <flux:card.title>Participants</flux:card.title>
                    <flux:card.description>
                        {{ $totalCount }}{{ $maxParticipants ? ' / ' . $maxParticipants : '' }} participants registered for {{ $event->name }}
                    </flux:card.description>
                </div>
                <div class="flex gap-2">
                    <flux:button variant="secondary" wire:click="exportCsv">
                        <flux:icon.download class="w-4 h-4 mr-2" />
                        Export CSV
                    </flux:button>
                    <flux:button variant="primary" wire:navigate href="/events/{{ $event->id }}/register">
                        <flux:icon.user-plus class="w-4 h-4 mr-2" />
                        Register Client
                    </flux:button>
                </div>
            </div>
        </flux:card.header>

        <flux:card.body>
            <!-- Filters -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                <flux:input
                    wire:model.live="search"
                    type="text"
                    placeholder="Search by name or email..."
                    class="md:col-span-2"
                />
                <flux:select wire:model.live="attendanceFilter">
                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="attended">Attended</option>
                    <option value="did_not_attend">Did Not Attend</option>
                </flux:select>
            </div>

            <!-- Bulk Actions -->
            @if(count($selectedClients) > 0)
                <div class="mb-4 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg flex items-center justify-between">
                    <span class="text-sm">{{ count($selectedClients) }} selected</span>
                    <div class="flex gap-2">
                        <flux:button size="sm" variant="secondary" wire:click="bulkUpdateAttendance('attended')">
                            Mark Attended
                        </flux:button>
                        <flux:button size="sm" variant="secondary" wire:click="bulkUpdateAttendance('did_not_attend')">
                            Mark Did Not Attend
                        </flux:button>
                    </div>
                </div>
            @endif

            <!-- Participants Table -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                    <thead>
                        <tr>
                            <th class="px-3 py-3 text-left">
                                <flux:checkbox wire:click="toggleSelectAll" />
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Name
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Email
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Registration
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Attendance
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Emails
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Notes
                            </th>
                            <th class="px-3 py-3 text-left text-xs font-medium text-zinc-500 uppercase tracking-wider">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach($participants as $participant)
                            <tr wire:key="participant-{{ $participant->id }}">
                                <td class="px-3 py-4">
                                    <flux:checkbox
                                        wire:model="selectedClients"
                                        value="{{ $participant->id }}"
                                    />
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    {{ $participant->name }}
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    {{ $participant->email }}
                                </td>
                                <td class="px-3 py-4 text-sm text-zinc-500">
                                    {{ $participant->registration_date->format('M j, Y g:i A') }}
                                </td>
                                <td class="px-3 py-4">
                                    <flux:select
                                        wire:change="updateAttendance({{ $participant->id }}, $event.target.value)"
                                        class="text-sm"
                                    >
                                        <option value="pending" @selected($participant->attendance_status === 'pending')>
                                            Pending
                                        </option>
                                        <option value="attended" @selected($participant->attendance_status === 'attended')>
                                            Attended
                                        </option>
                                        <option value="did_not_attend" @selected($participant->attendance_status === 'did_not_attend')>
                                            Did Not Attend
                                        </option>
                                    </flux:select>
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    <span class="text-green-600">{{ $participant->emails_sent }} sent</span>
                                    <span class="text-zinc-500 ml-2">{{ $participant->emails_pending }} pending</span>
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    @if($editingNotes === $participant->id)
                                        <div class="flex gap-1">
                                            <flux:input
                                                wire:model="noteText"
                                                type="text"
                                                class="text-sm"
                                                size="sm"
                                            />
                                            <flux:button
                                                size="xs"
                                                wire:click="saveNotes({{ $participant->id }})"
                                            >
                                                Save
                                            </flux:button>
                                        </div>
                                    @else
                                        <span
                                            wire:click="editNotes({{ $participant->id }})"
                                            class="cursor-pointer hover:text-blue-600"
                                        >
                                            {{ $participant->notes ?: '—' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 text-sm">
                                    @if($confirmingRemoval === $participant->id)
                                        <div class="flex gap-1">
                                            <flux:button
                                                size="xs"
                                                variant="danger"
                                                wire:click="removeParticipant"
                                            >
                                                Confirm
                                            </flux:button>
                                            <flux:button
                                                size="xs"
                                                variant="secondary"
                                                wire:click="$set('confirmingRemoval', null)"
                                            >
                                                Cancel
                                            </flux:button>
                                        </div>
                                    @else
                                        <flux:button
                                            size="xs"
                                            variant="ghost"
                                            wire:click="confirmRemove({{ $participant->id }})"
                                        >
                                            Remove
                                        </flux:button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-6">
                {{ $participants->links() }}
            </div>
        </flux:card.body>
    </flux:card>
</div>