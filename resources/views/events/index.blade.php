<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-zinc-800 dark:text-zinc-200">
            Events Management
        </h2>
    </x-slot>

    <div class="py-12">
        <flux:container>
            <livewire:events.dashboard />
        </flux:container>
    </div>
</x-app-layout>