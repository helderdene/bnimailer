@props([
    'src' => null,
    'alt' => '',
    'size' => 'base',
])

@php
$classes = match($size) {
    'xs' => 'h-6 w-6',
    'sm' => 'h-8 w-8',
    'base' => 'h-10 w-10',
    'lg' => 'h-12 w-12',
    'xl' => 'h-14 w-14',
    default => 'h-10 w-10',
};
@endphp

<img {{ $attributes->class(['inline-block rounded-full object-cover', $classes]) }} src="{{ $src }}" alt="{{ $alt }}" />