@props([
    'container' => true,
])

@if($container)
    <div {{ $attributes->class(['max-w-7xl mx-auto px-4 sm:px-6 lg:px-8']) }}>
        {{ $slot }}
    </div>
@else
    <div {{ $attributes }}>
        {{ $slot }}
    </div>
@endif