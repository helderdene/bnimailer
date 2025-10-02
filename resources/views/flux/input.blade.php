@props([
    'type' => 'text',
    'name' => null,
    'id' => null,
    'value' => '',
    'placeholder' => '',
    'required' => false,
    'disabled' => false,
    'readonly' => false,
])

<input {{ $attributes->class(['mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm']) }}
       type="{{ $type }}"
       @if($name) name="{{ $name }}" @endif
       @if($id) id="{{ $id }}" @endif
       @if($value) value="{{ $value }}" @endif
       @if($placeholder) placeholder="{{ $placeholder }}" @endif
       @if($required) required @endif
       @if($disabled) disabled @endif
       @if($readonly) readonly @endif
/>