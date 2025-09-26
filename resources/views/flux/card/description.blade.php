@props([
    'class' => '',
])

<p {{ $attributes->class([
    'text-sm text-zinc-600 dark:text-zinc-400',
    $class,
]) }}>
    {{ $slot }}
</p>