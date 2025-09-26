<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-zinc-800 dark:text-zinc-200">
                Register for Event
            </h2>
            <a href="{{ route('events.index') }}" class="text-sm text-zinc-600 dark:text-zinc-400 hover:text-zinc-800 dark:hover:text-zinc-200">
                ← Back to Events
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <flux:container>
            <livewire:events.register-client :event="$event" />
        </flux:container>
    </div>
</x-app-layout>