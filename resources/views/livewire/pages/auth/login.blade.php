<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <!-- Session Status -->
    @if (session('status'))
        <div class="rounded-lg bg-green-50 p-4 mb-4">
            <p class="text-sm font-medium text-green-800">{{ session('status') }}</p>
        </div>
    @endif

    <form wire:submit="login" class="space-y-6">
        <!-- Email Address -->
        <div class="space-y-1">
            <flux:label for="email">Email Address</flux:label>
            <flux:input
                wire:model="form.email"
                id="email"
                type="email"
                name="email"
                placeholder="you@example.com"
                required
                autofocus
                autocomplete="username" />
            @error('form.email')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Password -->
        <div class="space-y-1">
            <flux:label for="password">Password</flux:label>
            <flux:input
                wire:model="form.password"
                id="password"
                type="password"
                name="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password" />
            @error('form.password')
                <flux:error>{{ $message }}</flux:error>
            @enderror
        </div>

        <!-- Remember Me and Forgot Password -->
        <div class="flex items-center justify-between">
            <label class="flex items-center cursor-pointer">
                <input type="checkbox"
                       wire:model="form.remember"
                       name="remember"
                       class="h-4 w-4 text-red-600 focus:ring-red-500 border-gray-300 rounded">
                <span class="ml-2 text-sm text-gray-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <flux:link href="{{ route('password.request') }}" variant="primary" wire:navigate>
                    Forgot password?
                </flux:link>
            @endif
        </div>

        <!-- Submit Button -->
        <div>
            <flux:button type="submit" variant="primary" class="w-full justify-center bg-red-600 hover:bg-red-700 border-red-600 hover:border-red-700">
                Sign in
            </flux:button>
        </div>

        <!-- Register Link (moved inside the form for better spacing) -->
        @if (Route::has('register'))
            <div class="text-center pt-4 border-t border-gray-200">
                <p class="text-sm text-gray-600">
                    Don't have an account?
                    <flux:link href="{{ route('register') }}" variant="primary" wire:navigate>
                        Register here
                    </flux:link>
                </p>
            </div>
        @endif
    </form>
</div>