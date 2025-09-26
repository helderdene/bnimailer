@props([
    'class' => '',
])

<div {{ $attributes->class([
    'bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-lg shadow-sm',
    $class,
]) }}>
    {{ $slot }}
</div>