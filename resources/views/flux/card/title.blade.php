@props([
    'class' => '',
])

<h3 {{ $attributes->class([
    'text-base font-semibold text-zinc-900 dark:text-zinc-100',
    $class,
]) }}>
    {{ $slot }}
</h3>