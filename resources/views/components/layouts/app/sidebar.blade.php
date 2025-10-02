<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white">
        <div class="flex h-screen">
            <!-- Sidebar -->
            <flux:sidebar sticky stashable class="w-72 flex-shrink-0 border-e border-zinc-200 bg-zinc-50 z-40 h-screen flex flex-col">
                <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

                <a href="{{ route('dashboard') }}" class="block px-6 py-5" wire:navigate>
                    <x-app-logo />
                </a>

                <flux:navlist variant="outline" class="flex-1 px-3 space-y-6">
                    <flux:navlist.group :heading="__('My Workspace')" class="space-y-1">
                        <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate class="py-2.5 px-3">{{ __('My Dashboard') }}</flux:navlist.item>
                        <flux:navlist.item icon="calendar" :href="route('events.index')" :current="request()->routeIs('events.*')" wire:navigate class="py-2.5 px-3">{{ __('My Events') }}</flux:navlist.item>
                        <flux:navlist.item icon="users" :href="route('clients.index')" :current="request()->routeIs('clients.*')" wire:navigate class="py-2.5 px-3">{{ __('My Participants') }}</flux:navlist.item>
                        {{-- <flux:navlist.item icon="clock" href="/admin/queue-status" :current="request()->is('admin/queue-status')" wire:navigate class="py-2.5 px-3">{{ __('Queue Monitor') }}</flux:navlist.item> --}}
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('My Email System')" class="space-y-1">
                        <flux:navlist.item icon="envelope" :href="route('campaigns.dashboard')" :current="request()->routeIs('campaigns.dashboard')" wire:navigate class="py-2.5 px-3">{{ __('My Campaigns') }}</flux:navlist.item>
                        <flux:navlist.item icon="document" :href="route('templates.index')" :current="request()->routeIs('templates.*')" wire:navigate class="py-2.5 px-3">{{ __('My Templates') }}</flux:navlist.item>
                        <flux:navlist.item icon="clipboard-document-list" :href="route('campaigns.logs')" :current="request()->routeIs('campaigns.logs')" wire:navigate class="py-2.5 px-3">{{ __('Email History') }}</flux:navlist.item>
                    </flux:navlist.group>
                </flux:navlist>

                <flux:spacer />

                <!-- Desktop User Menu -->
                <div class="mt-auto pb-5">
                    <!-- User Profile Display with Sign Out -->
                    <div class="px-5 py-3 space-y-3">
                        <div class="p-4 rounded-lg bg-zinc-100">
                            <div class="flex items-center gap-2 mb-2">
                                <div class="w-2 h-2 bg-green-500 rounded-full"></div>
                                <div class="text-xs text-zinc-600 uppercase tracking-wide">Personal Workspace</div>
                            </div>
                            <div class="text-sm font-medium text-zinc-900 truncate">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-zinc-500 truncate">{{ auth()->user()->email }}</div>
                        </div>
                    </div>

                    <!-- Sign Out Button aligned with navigation items -->
                    <form method="POST" action="{{ route('logout') }}" class="px-3">
                        @csrf
                        <flux:navlist.item as="button" type="submit" icon="arrow-right-end-on-rectangle" class="py-2.5 px-3">
                            {{ __('Sign Out') }}
                        </flux:navlist.item>
                    </form>
                </div>
            </flux:sidebar>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col lg:ml-0">
                <!-- Mobile Header -->
                <flux:header class="lg:hidden flex-shrink-0">
                    <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

                    <flux:spacer />

                    <!-- Mobile User Info and Sign Out -->
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium hidden sm:block">{{ auth()->user()->name }}</span>

                        <!-- Sign Out Button -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <flux:button type="submit" variant="ghost" size="sm" title="Sign Out">
                                <flux:icon name="arrow-right-end-on-rectangle" class="w-4 h-4" />
                            </flux:button>
                        </form>
                    </div>
                </flux:header>

                <!-- Page Content -->
                <main class="flex-1 overflow-y-auto bg-white">
                    <div class="container mx-auto px-6 py-8">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @stack('modals')
        @livewireScripts
        @stack('scripts')
    </body>
</html>
