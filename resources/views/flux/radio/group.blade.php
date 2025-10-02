@props([
    'name' => null,
    'variant' => 'default',
])

<div {{ $attributes->class(['space-y-2']) }} @if($name) data-radio-group="{{ $name }}" @endif>
    {{ $slot }}
</div>