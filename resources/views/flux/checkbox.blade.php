@props([
    'checked' => false,
    'value' => null,
    'name' => null,
    'id' => null,
])

<div class="flex items-center">
    <input {{ $attributes->class(['h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded']) }}
           type="checkbox"
           @if($checked) checked @endif
           @if($value) value="{{ $value }}" @endif
           @if($name) name="{{ $name }}" @endif
           @if($id) id="{{ $id }}" @endif
    />
    @if($slot->isNotEmpty())
        <label @if($id) for="{{ $id }}" @endif class="ml-2 block text-sm text-gray-900">
            {{ $slot }}
        </label>
    @endif
</div>