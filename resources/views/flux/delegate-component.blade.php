@props([
    'component' => null,
])

@if($component)
    <x-dynamic-component :component="$component" {{ $attributes }}>
        {{ $slot }}
    </x-dynamic-component>
@else
    <div {{ $attributes }}>
        {{ $slot }}
    </div>
@endif