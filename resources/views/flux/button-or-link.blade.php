@props([
    'href' => null,
    'disabled' => false,
])

@php
$tag = $href && !$disabled ? 'a' : 'button';
@endphp

<{{ $tag }} {{ $attributes }} @if($tag === 'a') href="{{ $href }}" @else type="button" @endif @if($disabled) disabled @endif>
    {{ $slot }}
</{{ $tag }}>