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
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        /* Modern Card Styles */
        .modern-card {
            background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);
            border-radius: 16px;
            padding: 32px;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Event Info Card */
        .event-info-card {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            border-radius: 12px;
            padding: 24px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .event-info-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: pulse 4s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.5; }
            50% { transform: scale(1.1); opacity: 0.3; }
        }

        /* Form Input Styles */
        .modern-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
        }

        .modern-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
            transform: translateY(-1px);
        }

        .modern-input:hover:not(:focus) {
            border-color: #cbd5e1;
        }

        .modern-textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            transition: all 0.3s ease;
            background: white;
            resize: vertical;
            min-height: 100px;
        }

        .modern-textarea:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        /* Form Field Styles */
        .form-field {
            margin-bottom: 28px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .form-description {
            font-size: 13px;
            color: #64748b;
            margin-top: 6px;
        }

        .form-error {
            font-size: 13px;
            color: #dc2626;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Success Message */
        .success-message {
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white;
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Registration Stats */
        .stats-badge {
            background: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .stats-value {
            font-size: 18px;
            font-weight: 700;
        }

        .stats-label {
            font-size: 13px;
            opacity: 0.9;
        }

        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #eff6ff 0%, #f0f9ff 100%);
            border: 2px solid #dbeafe;
            border-radius: 12px;
            padding: 20px;
            margin-top: 24px;
        }

        .info-box-title {
            font-size: 14px;
            font-weight: 600;
            color: #1e40af;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-box-text {
            font-size: 13px;
            color: #3730a3;
            line-height: 1.6;
        }

        .info-box-list {
            margin-top: 12px;
            space-y: 8px;
        }

        .info-box-list li {
            font-size: 13px;
            color: #4338ca;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 8px 0;
            border-bottom: 1px solid rgba(99, 102, 241, 0.1);
        }

        .info-box-list li:last-child {
            border-bottom: none;
        }

        .info-box-list li strong {
            font-weight: 600;
            color: #312e81;
        }

        /* Button Styles */
        .btn-primary {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
            padding: 12px 28px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(99, 102, 241, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 12px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: white;
            color: #64748b;
            padding: 12px 28px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            border: 2px solid #e2e8f0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            transform: translateY(-1px);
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

        /* Progress Bar */
        .capacity-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 8px;
        }

        .capacity-fill {
            height: 100%;
            background: linear-gradient(90deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        /* Dark mode adjustments */
        @media (prefers-color-scheme: dark) {
            .modern-card {
                background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
                border-color: rgba(255, 255, 255, 0.1);
            }

            .modern-input,
            .modern-textarea {
                background: #1e293b;
                border-color: #334155;
                color: #f1f5f9;
            }

            .modern-input:focus,
            .modern-textarea:focus {
                border-color: #818cf8;
                box-shadow: 0 0 0 4px rgba(129, 140, 248, 0.1);
            }

            .form-label {
                color: #f1f5f9;
            }

            .form-description {
                color: #94a3b8;
            }

            .info-box {
                background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
                border-color: #3b82f6;
            }

            .info-box-title {
                color: #dbeafe;
            }

            .info-box-text {
                color: #bfdbfe;
            }

            .info-box-list li {
                color: #93c5fd;
                border-color: rgba(147, 197, 253, 0.2);
            }

            .info-box-list li strong {
                color: #dbeafe;
            }

            .btn-secondary {
                background: #1e293b;
                border-color: #334155;
                color: #cbd5e1;
            }

            .btn-secondary:hover {
                background: #334155;
                border-color: #475569;
            }
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Register for Event
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Add a new participant to the event</p>
            </div>
            <div class="flex gap-3">
                <button onclick="window.location.href='/events/{{ $event->id }}/participants'"
                    class="px-4 py-2 bg-gray-100 text-gray-700 font-medium rounded-lg hover:bg-gray-200 transition-all duration-200 flex items-center gap-2 text-sm">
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

    <!-- Event Info Card -->
    <div class="event-info-card mb-8 animate-slide-up" style="animation-delay: 0.1s;">
        <div class="relative z-10">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-2xl font-bold mb-2">{{ $event->name }}</h2>
                    <div class="flex items-center gap-4 text-white/90">
                        <div class="flex items-center gap-2">
                            <flux:icon name="calendar" class="w-4 h-4" />
                            {{ $event->event_date->format('l, F j, Y') }}
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:icon name="clock" class="w-4 h-4" />
                            {{ \Carbon\Carbon::parse($event->event_time)->format('g:i A') }}
                        </div>
                        <div class="flex items-center gap-2">
                            <flux:icon name="globe-alt" class="w-4 h-4" />
                            {{ $event->timezone }}
                        </div>
                    </div>
                </div>

                <div class="stats-badge">
                    <div class="text-center">
                        <div class="stats-value text-indigo-600">{{ $registrationCount }}</div>
                        <div class="stats-label text-gray-600">Registered</div>
                    </div>
                    @if($maxParticipants)
                        <div class="text-center border-l border-gray-200 pl-3">
                            <div class="stats-value text-gray-900">{{ $maxParticipants }}</div>
                            <div class="stats-label text-gray-600">Capacity</div>
                        </div>
                    @endif
                </div>
            </div>

            @if($maxParticipants)
                <div class="capacity-bar">
                    <div class="capacity-fill" style="width: {{ min(100, ($registrationCount / $maxParticipants) * 100) }}%"></div>
                </div>
                @if($spotsRemaining !== null && $spotsRemaining <= 5)
                    <div class="mt-3 text-yellow-200 font-semibold text-sm">
                        ⚠️ Only {{ $spotsRemaining }} {{ $spotsRemaining === 1 ? 'spot' : 'spots' }} remaining!
                    </div>
                @endif
            @endif
        </div>
    </div>

    <!-- Registration Form -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.2s;">
        @if($showSuccess)
            <div class="success-message">
                <flux:icon name="check-circle" class="w-6 h-6" />
                <div>{{ $successMessage }}</div>
            </div>
        @endif

        @error('event')
            <div class="mb-6 p-4 bg-red-50 border-2 border-red-200 text-red-800 rounded-lg">
                <div class="flex items-center">
                    <flux:icon name="exclamation-circle" class="w-5 h-5 mr-2 text-red-600" />
                    {{ $message }}
                </div>
            </div>
        @enderror

        <form wire:submit="register">
            <h2 class="text-lg font-semibold text-gray-900 mb-6 flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center">
                    <flux:icon name="user-plus" class="w-4 h-4 text-white" />
                </div>
                Participant Information
            </h2>

            <div class="form-field">
                <label class="form-label" for="name">Full Name *</label>
                <input
                    wire:model="name"
                    id="name"
                    type="text"
                    class="modern-input"
                    placeholder="John Doe"
                    required
                />
                @error('name')
                    <div class="form-error">
                        <flux:icon name="exclamation-circle" class="w-4 h-4" />
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="form-field">
                <label class="form-label" for="email">Email Address *</label>
                <input
                    wire:model="email"
                    id="email"
                    type="email"
                    class="modern-input"
                    placeholder="john@example.com"
                    required
                />
                <div class="form-description">Must be unique for this event. They will receive automated emails.</div>
                @error('email')
                    <div class="form-error">
                        <flux:icon name="exclamation-circle" class="w-4 h-4" />
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <div class="form-field">
                <label class="form-label" for="notes">Notes (Optional)</label>
                <textarea
                    wire:model="notes"
                    id="notes"
                    class="modern-textarea"
                    placeholder="Any special requirements, dietary restrictions, or other notes..."
                ></textarea>
                @error('notes')
                    <div class="form-error">
                        <flux:icon name="exclamation-circle" class="w-4 h-4" />
                        {{ $message }}
                    </div>
                @enderror
            </div>

            <!-- Action Buttons -->
            <div class="pt-6 border-t border-gray-200 flex items-center justify-between">
                <button type="button" class="btn-secondary" onclick="window.location.href='/events/{{ $event->id }}'">
                    <flux:icon name="arrow-left" class="w-4 h-4" />
                    Back to Event
                </button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                    <flux:icon name="user-plus" class="w-4 h-4" />
                    Register Participant
                    <span wire:loading wire:target="register" class="ml-2">
                        <flux:icon name="arrow-path" class="w-4 h-4 animate-spin" />
                    </span>
                </button>
            </div>
        </form>
    </div>

    <!-- Email Schedule Info Box -->
    <div class="info-box animate-slide-up" style="animation-delay: 0.3s;">
        <h3 class="info-box-title">
            <flux:icon name="envelope" class="w-5 h-5" />
            Automated Email Schedule
        </h3>
        <p class="info-box-text">
            Upon registration, the participant will automatically receive emails at the following times:
        </p>
        <ul class="info-box-list">
            <li>
                <flux:icon name="envelope" class="w-4 h-4 text-indigo-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong>Welcome Email</strong><br>
                    <span class="text-xs">{{ $event->calculateEmailDates()['welcome'] }} (5 days before event)</span>
                </div>
            </li>
            <li>
                <flux:icon name="bell" class="w-4 h-4 text-blue-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong>Reminder Email</strong><br>
                    <span class="text-xs">{{ $event->calculateEmailDates()['reminder'] }} (1 day before event)</span>
                </div>
            </li>
            <li>
                <flux:icon name="check-circle" class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong>Post-Event Email</strong><br>
                    <span class="text-xs">{{ $event->calculateEmailDates()['post_event'] }} (Thank you or Sorry we missed you)</span>
                </div>
            </li>
            <li>
                <flux:icon name="arrow-path" class="w-4 h-4 text-purple-600 flex-shrink-0 mt-0.5" />
                <div>
                    <strong>Follow-up Email</strong><br>
                    <span class="text-xs">{{ $event->calculateEmailDates()['follow_up'] }} (1 day after event)</span>
                </div>
            </li>
        </ul>
    </div>
</div>