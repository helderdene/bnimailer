@props([
    'tooltip' => '',
])

<flux:tooltip :content="$tooltip" {{ $attributes }}>
    {{ $slot }}
</flux:tooltip>