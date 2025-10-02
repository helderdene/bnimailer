@props([
    'class' => '',
])

<h3 {{ $attributes->class([
    'text-base font-semibold text-zinc-900',
    $class,
]) }}>
    {{ $slot }}
</h3>