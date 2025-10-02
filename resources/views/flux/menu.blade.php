@props([
    'trigger' => null,
])

<div {{ $attributes->class(['relative inline-block text-left']) }} x-data="{ open: false }">
    @if($trigger)
        <div @click="open = !open">
            {{ $trigger }}
        </div>
    @endif

    <div x-show="open"
         @click.away="open = false"
         x-transition:enter="transition ease-out duration-100"
         x-transition:enter-start="transform opacity-0 scale-95"
         x-transition:enter-end="transform opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="transform opacity-100 scale-100"
         x-transition:leave-end="transform opacity-0 scale-95"
         class="absolute right-0 z-10 mt-2 w-56 origin-top-right rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none">
        <div class="py-1">
            {{ $slot }}
        </div>
    </div>
</div>