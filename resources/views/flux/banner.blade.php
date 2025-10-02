@props(['variant' => 'info'])

@php
    $classes = match($variant) {
        'warning' => 'bg-amber-50 border-amber-200',
        'danger', 'error' => 'bg-red-50 border-red-200',
        'success' => 'bg-green-50 border-green-200',
        default => 'bg-blue-50 border-blue-200',
    };
@endphp

<div {{ $attributes->class(['p-4 rounded-lg border', $classes]) }}>
    {{ $slot }}
</div>