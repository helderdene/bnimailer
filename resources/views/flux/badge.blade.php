@props([
    'variant' => 'default',
    'size' => 'sm',
])

@php
$classes = match($variant) {
    'primary' => 'bg-blue-100 text-blue-800',
    'secondary' => 'bg-gray-100 text-gray-800',
    'success' => 'bg-green-100 text-green-800',
    'warning' => 'bg-yellow-100 text-yellow-800',
    'danger' => 'bg-red-100 text-red-800',
    default => 'bg-gray-100 text-gray-800',
};

$sizeClasses = match($size) {
    'xs' => 'px-2 py-0.5 text-xs',
    'sm' => 'px-2.5 py-0.5 text-sm',
    'md' => 'px-3 py-1 text-sm',
    default => 'px-2.5 py-0.5 text-sm',
};
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full font-medium', $classes, $sizeClasses]) }}>
    {{ $slot }}
</span>