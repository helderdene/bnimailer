<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        \Log::info('Registration attempt started', ['email' => $this->email]);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        \Log::info('Validation passed', $validated);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered($user = User::create($validated)));

        Auth::login($user);

        // Use session flash message for debugging
        session()->flash('message', 'Registration successful!');

        // Don't return in a void method - just call redirect
        $this->redirect(route('dashboard'), navigate: true);
    }
}; ?>

<div>
    <!-- Debug info -->
    @if (session()->has('message'))
        <div style="padding: 10px; background: green; color: white; margin-bottom: 10px;">
            {{ session('message') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="padding: 10px; background: red; color: white; margin-bottom: 10px;">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit.prevent="register" class="space-y-6">
        <!-- Name -->
        <div class="space-y-1">
            <flux:label for="name">Full Name</flux:label>
            <flux:input
                wire:model="name"
                id="name"
                type="text"
                name="name"
                placeholder="John Doe"
                required
                autofocus
                autocomplete="name" />
            @error('name')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Email Address -->
        <div class="space-y-1">
            <flux:label for="email">Email Address</flux:label>
            <flux:input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                placeholder="you@example.com"
                required
                autocomplete="username" />
            @error('email')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Password -->
        <div class="space-y-1">
            <flux:label for="password">Password</flux:label>
            <flux:input
                wire:model="password"
                id="password"
                type="password"
                name="password"
                placeholder="Create a strong password"
                required
                autocomplete="new-password" />
            @error('password')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div class="space-y-1">
            <flux:label for="password_confirmation">Confirm Password</flux:label>
            <flux:input
                wire:model="password_confirmation"
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                placeholder="Re-enter your password"
                required
                autocomplete="new-password" />
            @error('password_confirmation')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Terms and Conditions (optional) -->
        <div class="text-xs text-gray-600">
            By registering, you agree to our Terms of Service and Privacy Policy.
        </div>

        <!-- Submit Button -->
        <div>
            <flux:button type="submit" variant="primary" class="w-full justify-center bg-red-600 hover:bg-red-700 border-red-600 hover:border-red-700">
                Create Account
            </flux:button>
        </div>

        <!-- Login Link -->
        <div class="text-center pt-4 border-t border-gray-200">
            <p class="text-sm text-gray-600">
                Already have an account?
                <flux:link href="{{ route('login') }}" variant="primary" wire:navigate>
                    Sign in
                </flux:link>
            </p>
        </div>
    </form>
</div>