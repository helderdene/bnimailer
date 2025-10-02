@props([
    'href' => null,
    'disabled' => false,
])

@php
$tag = $href && !$disabled ? 'a' : 'div';
@endphp

<{{ $tag }} {{ $attributes }} @if($href && !$disabled) href="{{ $href }}" @endif>
    {{ $slot }}
</{{ $tag }}>