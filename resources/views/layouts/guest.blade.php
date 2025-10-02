<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'BNI Eagles') }} - Login</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen bg-gradient-to-br from-gray-50 to-gray-100 flex flex-col justify-center items-center px-4 sm:px-6 lg:px-8">
            <!-- Logo and Title -->
            <div class="text-center mb-8">
                <a href="/" wire:navigate class="inline-block">
                    <img src="{{ asset('bni.png') }}" alt="BNI Eagles" class="h-16 w-auto mx-auto mb-4">
                </a>
                <h1 class="text-3xl font-bold text-gray-900">BNI Eagles</h1>
                <p class="text-lg text-gray-600 mt-1">Mailer System</p>
            </div>

            <!-- Login Card -->
            <div class="w-full sm:max-w-md">
                <div class="bg-white shadow-xl rounded-2xl px-8 py-10">
                    @if(request()->routeIs('login'))
                        <h2 class="text-2xl font-semibold text-gray-900 text-center mb-8">
                            Sign in to your account
                        </h2>
                    @elseif(request()->routeIs('register'))
                        <h2 class="text-2xl font-semibold text-gray-900 text-center mb-8">
                            Create your account
                        </h2>
                    @elseif(request()->routeIs('password.request'))
                        <h2 class="text-2xl font-semibold text-gray-900 text-center mb-8">
                            Reset your password
                        </h2>
                    @else
                        <h2 class="text-2xl font-semibold text-gray-900 text-center mb-8">
                            BNI Eagles
                        </h2>
                    @endif
                    {{ $slot }}
                </div>
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center">
                <p class="text-xs text-gray-500">
                    © {{ date('Y') }} BNI Eagles. All rights reserved.
                </p>
            </div>
        </div>
        @livewireScripts
    </body>
</html>