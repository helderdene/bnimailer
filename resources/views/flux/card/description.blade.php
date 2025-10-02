@props([
    'class' => '',
])

<p {{ $attributes->class([
    'text-sm text-zinc-600',
    $class,
]) }}>
    {{ $slot }}
</p>