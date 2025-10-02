@props([
    'variant' => 'primary',
    'size' => 'base',
    'type' => 'button',
    'href' => null,
])

@php
$tag = $href ? 'a' : 'button';

$classes = match($variant) {
    'primary' => 'bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500',
    'secondary' => 'bg-gray-200 text-gray-900 hover:bg-gray-300 focus:ring-gray-500',
    'outline' => 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus:ring-indigo-500',
    'ghost' => 'text-gray-700 hover:bg-gray-100 focus:ring-gray-500',
    'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500',
    default => 'bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500',
};

$sizeClasses = match($size) {
    'xs' => 'px-2.5 py-1.5 text-xs',
    'sm' => 'px-3 py-2 text-sm',
    'base' => 'px-4 py-2 text-sm',
    'lg' => 'px-4 py-2 text-base',
    'xl' => 'px-6 py-3 text-base',
    default => 'px-4 py-2 text-sm',
};
@endphp

<{{ $tag }} {{ $attributes->class(['inline-flex items-center justify-center font-medium rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed', $classes, $sizeClasses]) }} @if($tag === 'button') type="{{ $type }}" @endif @if($href) href="{{ $href }}" @endif>
    {{ $slot }}
</{{ $tag }}>