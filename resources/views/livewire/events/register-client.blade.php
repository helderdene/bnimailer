<?php

use App\Models\Event;
use App\Services\ParticipantService;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new class extends Component {
    public Event $event;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email|max:255')]
    public string $email = '';

    #[Validate('nullable|string|max:500')]
    public ?string $notes = '';

    public bool $showSuccess = false;
    public string $successMessage = '';

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function register(ParticipantService $participantService)
    {
        $this->validate();

        // Check if registration is allowed
        $canRegister = $participantService->canRegister($this->event);
        if (!$canRegister['allowed']) {
            $this->addError('event', $canRegister['reason']);
            return;
        }

        // Check for duplicate email
        if ($participantService->isEmailRegistered($this->event, $this->email)) {
            $this->addError('email', 'This email is already registered for this event.');
            return;
        }

        // Register the client
        $client = $participantService->registerClient($this->event, [
            'name' => trim($this->name),
            'email' => trim($this->email),
            'notes' => $this->notes ? trim($this->notes) : null,
        ]);

        // Show success message
        $this->successMessage = "Successfully registered {$client->name} for {$this->event->name}. Email campaigns have been scheduled.";
        $this->showSuccess = true;

        // Reset form
        $this->reset(['name', 'email', 'notes']);

        // Dispatch event
        $this->dispatch('client-registered', clientId: $client->id);
    }

    public function with(): array
    {
        return [
            'registrationCount' => $this->event->registrationCount(),
            'maxParticipants' => $this->event->max_participants,
            'spotsRemaining' => $this->event->max_participants
                ? $this->event->max_participants - $this->event->registrationCount()
                : null,
        ];
    }
}; ?>

<div>
    <flux:card>
        <flux:card.header>
            <flux:card.title>Register Client</flux:card.title>
            <flux:card.description>
                Register a participant for {{ $event->name }}
            </flux:card.description>
        </flux:card.header>

        <flux:card.body>
            <!-- Event Info -->
            <div class="mb-6 p-4 bg-zinc-50 dark:bg-zinc-800 rounded-lg">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="font-medium text-zinc-600 dark:text-zinc-400">Event:</span>
                        <span class="ml-2">{{ $event->name }}</span>
                    </div>
                    <div>
                        <span class="font-medium text-zinc-600 dark:text-zinc-400">Date:</span>
                        <span class="ml-2">{{ $event->event_date->format('F j, Y') }}</span>
                    </div>
                    <div>
                        <span class="font-medium text-zinc-600 dark:text-zinc-400">Time:</span>
                        <span class="ml-2">{{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }} {{ $event->timezone }}</span>
                    </div>
                    <div>
                        <span class="font-medium text-zinc-600 dark:text-zinc-400">Registered:</span>
                        <span class="ml-2">
                            {{ $registrationCount }}
                            @if($maxParticipants)
                                / {{ $maxParticipants }}
                                @if($spotsRemaining <= 5)
                                    <span class="text-orange-600 dark:text-orange-400 font-medium">
                                        ({{ $spotsRemaining }} spots left)
                                    </span>
                                @endif
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            @if($showSuccess)
                <flux:alert type="success" class="mb-6">
                    {{ $successMessage }}
                </flux:alert>
            @endif

            <form wire:submit="register" class="space-y-6">
                <flux:field>
                    <flux:label for="name">Full Name</flux:label>
                    <flux:input
                        wire:model="name"
                        id="name"
                        type="text"
                        placeholder="John Doe"
                        required
                    />
                    <flux:error name="name" />
                </flux:field>

                <flux:field>
                    <flux:label for="email">Email Address</flux:label>
                    <flux:input
                        wire:model="email"
                        id="email"
                        type="email"
                        placeholder="john@example.com"
                        required
                    />
                    <flux:description>Must be unique for this event</flux:description>
                    <flux:error name="email" />
                </flux:field>

                <flux:field>
                    <flux:label for="notes">Notes (Optional)</flux:label>
                    <flux:textarea
                        wire:model="notes"
                        id="notes"
                        rows="3"
                        placeholder="Any special requirements or notes..."
                    />
                    <flux:error name="notes" />
                </flux:field>

                <flux:error name="event" />

                <flux:separator />

                <div class="flex items-center justify-between">
                    <flux:button type="button" variant="secondary" wire:navigate href="/events/{{ $event->id }}">
                        Back to Event
                    </flux:button>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled">
                        <flux:icon.user-plus class="w-4 h-4 mr-2" />
                        Register Client
                    </flux:button>
                </div>
            </form>
        </flux:card.body>
    </flux:card>

    <!-- Email Schedule Info -->
    <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
        <h3 class="text-sm font-medium text-blue-900 dark:text-blue-100 mb-2">
            Automated Email Schedule
        </h3>
        <p class="text-sm text-blue-700 dark:text-blue-200 mb-2">
            Upon registration, the following emails will be automatically scheduled:
        </p>
        <ul class="space-y-1 text-sm text-blue-600 dark:text-blue-300">
            <li>• <strong>Welcome Email:</strong> {{ $event->calculateEmailDates()['welcome'] }}</li>
            <li>• <strong>Reminder Email:</strong> {{ $event->calculateEmailDates()['reminder'] }}</li>
            <li>• <strong>Post-Event Email:</strong> {{ $event->calculateEmailDates()['post_event'] }} (based on attendance)</li>
            <li>• <strong>Follow-up Email:</strong> {{ $event->calculateEmailDates()['follow_up'] }}</li>
        </ul>
    </div>
</div>