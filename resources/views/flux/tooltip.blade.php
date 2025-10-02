@props([
    'content' => '',
    'position' => 'top',
])

<div {{ $attributes->class(['relative inline-block']) }}
     x-data="{ showTooltip: false }"
     @mouseenter="showTooltip = true"
     @mouseleave="showTooltip = false">
    {{ $slot }}

    <div x-show="showTooltip"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 transform scale-95"
         x-transition:enter-end="opacity-100 transform scale-100"
         x-transition:leave="transition ease-in duration-75"
         x-transition:leave-start="opacity-100 transform scale-100"
         x-transition:leave-end="opacity-0 transform scale-95"
         class="absolute z-10 px-2 py-1 text-sm text-white bg-gray-900 rounded shadow-lg whitespace-nowrap {{ match($position) {
             'top' => 'bottom-full left-1/2 transform -translate-x-1/2 mb-1',
             'bottom' => 'top-full left-1/2 transform -translate-x-1/2 mt-1',
             'left' => 'right-full top-1/2 transform -translate-y-1/2 mr-1',
             'right' => 'left-full top-1/2 transform -translate-y-1/2 ml-1',
             default => 'bottom-full left-1/2 transform -translate-x-1/2 mb-1',
         } }}"
         style="display: none;">
        {{ $content }}
    </div>
</div>