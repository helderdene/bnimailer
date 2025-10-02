@props([])

<aside {{ $attributes->class(['flex h-screen w-64 flex-col overflow-y-auto bg-white border-r border-gray-200']) }}>
    {{ $slot }}
</aside>