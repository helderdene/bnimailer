<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <div class="flex h-screen">
            <!-- Sidebar -->
            <flux:sidebar sticky stashable class="w-64 flex-shrink-0 border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 z-40 h-screen flex flex-col">
                <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

                <a href="{{ route('dashboard') }}" class="block px-4 py-4" wire:navigate>
                    <x-app-logo />
                </a>

                <flux:navlist variant="outline" class="flex-1">
                    <flux:navlist.group :heading="__('Platform')">
                        <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>{{ __('Dashboard') }}</flux:navlist.item>
                        <flux:navlist.item icon="calendar" :href="route('events.index')" :current="request()->routeIs('events.*')" wire:navigate>{{ __('Events') }}</flux:navlist.item>
                        {{-- <flux:navlist.item icon="check-circle" :href="route('events.attendance')" :current="request()->routeIs('events.attendance')" wire:navigate>{{ __('Record Attendance') }}</flux:navlist.item> --}}
                        {{-- <flux:navlist.item icon="clock" :href="route('attendance.history')" :current="request()->routeIs('attendance.history')" wire:navigate>{{ __('Attendance History') }}</flux:navlist.item> --}}
                        {{-- <flux:navlist.item icon="chart-bar" :href="route('attendance.analytics')" :current="request()->routeIs('attendance.analytics')" wire:navigate>{{ __('Analytics Dashboard') }}</flux:navlist.item> --}}
                    </flux:navlist.group>

                    <flux:navlist.group :heading="__('Email Campaigns')">
                        <flux:navlist.item icon="envelope" :href="route('campaigns.dashboard')" :current="request()->routeIs('campaigns.dashboard')" wire:navigate>{{ __('Campaigns') }}</flux:navlist.item>
                        <flux:navlist.item icon="document-duplicate" :href="route('templates.index')" :current="request()->routeIs('templates.*')" wire:navigate>{{ __('Email Templates') }}</flux:navlist.item>
                        <flux:navlist.item icon="document-text" :href="route('campaigns.logs')" :current="request()->routeIs('campaigns.logs')" wire:navigate>{{ __('Email Logs') }}</flux:navlist.item>
                        {{-- <flux:navlist.item icon="chart-pie" :href="route('analytics.dashboard')" :current="request()->routeIs('analytics.*')" wire:navigate>{{ __('Email Analytics') }}</flux:navlist.item> --}}
                    </flux:navlist.group>
                </flux:navlist>

                <flux:spacer />

                <!-- Desktop User Menu -->
                <div class="mt-auto pb-4">
                    <flux:dropdown class="hidden lg:block" position="top" align="start">
                    <flux:profile
                        :name="auth()->user()->name"
                        :avatar="auth()->user()->avatar ?: null"
                        :initials="auth()->user()->initials()"
                        icon:trailing="chevrons-up-down"
                    />

                    <flux:menu class="w-[220px]">
                        <flux:menu.radio.group>
                            <div class="p-0 text-sm font-normal">
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-sm">
                                        <span
                                            class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                        >
                                            @if (auth()->user()->avatar)
                                                <img src="{{ auth()->user()->avatar }}" />
                                            @else
                                                {{ auth()->user()->initials() }}
                                            @endif
                                        </span>
                                    </span>

                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                        <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                    </div>
                                </div>
                            </div>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <flux:menu.radio.group>
                            <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                                {{ __('Log Out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                    </flux:dropdown>
                </div>
            </flux:sidebar>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col lg:ml-0">
                <!-- Mobile Header -->
                <flux:header class="lg:hidden flex-shrink-0">
                    <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

                    <flux:spacer />

                    <flux:dropdown position="top" align="end">
                        <flux:profile
                            :avatar="auth()->user()->avatar ?: null"
                            :initials="auth()->user()->initials()"
                            icon-trailing="chevron-down"
                        />

                        <flux:menu>
                            <flux:menu.radio.group>
                                <div class="p-0 text-sm font-normal">
                                    <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                        <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-sm">
                                            @if (auth()->user()->avatar)
                                                <img src="{{ auth()->user()->avatar }}" />
                                            @else
                                                <span
                                                    class="flex h-full w-full items-center justify-center rounded-sm bg-neutral-200 text-black dark:bg-neutral-700 dark:text-white"
                                                >
                                                    {{ auth()->user()->initials() }}
                                                </span>
                                            @endif
                                        </span>

                                        <div class="grid flex-1 text-start text-sm leading-tight">
                                            <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                            <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                                        </div>
                                    </div>
                                </div>
                            </flux:menu.radio.group>

                            <flux:menu.separator />

                            <flux:menu.radio.group>
                                <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}</flux:menu.item>
                            </flux:menu.radio.group>

                            <flux:menu.separator />

                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                                    {{ __('Log Out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </flux:header>

                <!-- Page Content -->
                <main class="flex-1 overflow-y-auto bg-white dark:bg-zinc-800">
                    <div class="container mx-auto px-6 py-8">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
