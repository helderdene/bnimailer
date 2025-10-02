@props([
    'class' => '',
])

<div {{ $attributes->class([
    'bg-white border border-zinc-200 rounded-lg shadow-sm',
    $class,
]) }}>
    {{ $slot }}
</div>