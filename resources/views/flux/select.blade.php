@props([
    'name' => null,
    'id' => null,
    'required' => false,
    'disabled' => false,
])

<select {{ $attributes->class(['mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm']) }}
        @if($name) name="{{ $name }}" @endif
        @if($id) id="{{ $id }}" @endif
        @if($required) required @endif
        @if($disabled) disabled @endif
>
    {{ $slot }}
</select>