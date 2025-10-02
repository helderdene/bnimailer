@props([
    'name' => 'question-mark-circle',
    'variant' => 'outline',
    'size' => 'base',
])

@php
$sizeClasses = match($size) {
    'micro' => 'h-3 w-3',
    'mini' => 'h-4 w-4',
    'sm' => 'h-5 w-5',
    'base' => 'h-6 w-6',
    'lg' => 'h-8 w-8',
    'xl' => 'h-10 w-10',
    default => 'h-6 w-6',
};
@endphp

@if(view()->exists("flux.icon.{$name}"))
    @include("flux.icon.{$name}", ['attributes' => $attributes->class([$sizeClasses]), 'variant' => $variant])
@else
    <svg {{ $attributes->class(['inline', $sizeClasses]) }} fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c0-1.297.905-2.25 2.121-2.25s2.121.953 2.121 2.25c0 1.297-.905 2.25-2.121 2.25s-2.121-.953-2.121-2.25zm0 0v6.75m0 0h4.242" />
    </svg>
@endif