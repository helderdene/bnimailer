<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>BNI Eagles - Mailer System</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            .stat-number {
                background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
            }
        </style>
    </head>
    <body class="antialiased font-sans">
        <div class="min-h-screen bg-gray-50">
            <!-- Header -->
            <header class="bg-white border-b border-gray-100">
                <div class="max-w-7xl mx-auto px-6 py-4">
                    <div class="flex justify-between items-center">
                        <!-- Logo -->
                        <div class="flex items-center space-x-3">
                            <img src="{{ asset('bni.png') }}" alt="BNI Eagles" class="h-12 w-auto">
                            <div>
                                <h1 class="text-xl font-bold text-gray-900">BNI Eagles</h1>
                                <p class="text-sm text-gray-600 font-medium">Mailer System</p>
                            </div>
                        </div>

                        <!-- Navigation -->
                        <nav>
                            @auth
                                <a href="{{ url('/dashboard') }}"
                                   class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                   class="text-gray-600 hover:text-gray-900 text-sm font-medium transition-colors">
                                    Log in
                                </a>
                            @endauth
                        </nav>
                    </div>
                </div>
            </header>

            <!-- Main Content -->
            <main>
                <!-- Hero Section -->
                <section class="py-20">
                    <div class="max-w-4xl mx-auto px-6 text-center">
                        <h1 class="text-5xl font-bold text-gray-900 mb-2">
                            Welcome to
                        </h1>
                        <h2 class="text-5xl font-bold text-gray-900 mb-3">
                            BNI Eagles
                        </h2>
                        <p class="text-4xl font-bold text-red-600 mb-6">
                            Mailer System
                        </p>
                        <p class="text-gray-600 text-lg max-w-2xl mx-auto leading-relaxed">
                            Streamline your chapter's email communications with our automated system designed
                            specifically for BNI Eagles meetings and events.
                        </p>
                    </div>
                </section>

                <!-- Features Section -->
                <section class="py-12">
                    <div class="max-w-6xl mx-auto px-6">
                        <div class="grid md:grid-cols-3 gap-8">
                            <!-- Feature 1 -->
                            <div class="bg-white rounded-xl p-8 text-center hover:shadow-lg transition-shadow">
                                <div class="w-20 h-20 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-3">
                                    Automated Email Campaigns
                                </h3>
                                <p class="text-gray-600 text-sm leading-relaxed">
                                    Schedule and send automated reminders for Tuesday meetings, follow-ups, and
                                    attendance-based communications.
                                </p>
                            </div>

                            <!-- Feature 2 -->
                            <div class="bg-white rounded-xl p-8 text-center hover:shadow-lg transition-shadow">
                                <div class="w-20 h-20 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-3">
                                    Attendance Tracking
                                </h3>
                                <p class="text-gray-600 text-sm leading-relaxed">
                                    Track member attendance and trigger customized email sequences based on
                                    participation patterns.
                                </p>
                            </div>

                            <!-- Feature 3 -->
                            <div class="bg-white rounded-xl p-8 text-center hover:shadow-lg transition-shadow">
                                <div class="w-20 h-20 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                    <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                    </svg>
                                </div>
                                <h3 class="text-lg font-semibold text-gray-900 mb-3">
                                    Real-time Analytics
                                </h3>
                                <p class="text-gray-600 text-sm leading-relaxed">
                                    Monitor email delivery rates, engagement metrics, and queue performance with comprehensive
                                    dashboards.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- CTA Section -->
                <section class="py-16">
                    <div class="max-w-4xl mx-auto px-6">
                        <div class="bg-red-600 rounded-3xl p-12 text-center">
                            <h3 class="text-3xl font-bold text-white mb-4">
                                Ready to Streamline Your Chapter Communications?
                            </h3>
                            <p class="text-red-100 text-lg mb-8 max-w-2xl mx-auto">
                                Join BNI Eagles in revolutionizing how we manage meeting communications and
                                member engagement.
                            </p>
                            @auth
                                <a href="{{ url('/dashboard') }}"
                                   class="inline-flex items-center px-8 py-4 bg-white text-red-600 rounded-xl font-semibold hover:bg-gray-50 transition-all transform hover:scale-105">
                                    Go to Dashboard
                                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </a>
                            @else
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center px-8 py-4 bg-white text-red-600 rounded-xl font-semibold hover:bg-gray-50 transition-all transform hover:scale-105">
                                    Sign In
                                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                    </svg>
                                </a>
                            @endauth
                        </div>
                    </div>
                </section>

                <!-- Stats Section -->
                <section class="py-16 bg-white">
                    <div class="max-w-6xl mx-auto px-6">
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-8">
                            <!-- Stat 1 -->
                            <div class="text-center">
                                <div class="text-4xl font-bold stat-number mb-2">100+</div>
                                <p class="text-gray-600 text-sm">Active Members</p>
                            </div>

                            <!-- Stat 2 -->
                            <div class="text-center">
                                <div class="text-4xl font-bold stat-number mb-2">52</div>
                                <p class="text-gray-600 text-sm">Weekly Meetings</p>
                            </div>

                            <!-- Stat 3 -->
                            <div class="text-center">
                                <div class="text-4xl font-bold stat-number mb-2">1000+</div>
                                <p class="text-gray-600 text-sm">Emails Sent</p>
                            </div>

                            <!-- Stat 4 -->
                            <div class="text-center">
                                <div class="text-4xl font-bold stat-number mb-2">99%</div>
                                <p class="text-gray-600 text-sm">Delivery Rate</p>
                            </div>
                        </div>
                    </div>
                </section>
            </main>

            <!-- Footer -->
            <footer class="bg-white border-t border-gray-100 py-8">
                <div class="max-w-7xl mx-auto px-6">
                    <div class="flex flex-col md:flex-row justify-between items-center">
                        <div class="flex items-center space-x-2 mb-4 md:mb-0">
                            <img src="{{ asset('bni.png') }}" alt="BNI Eagles" class="h-8 w-auto">
                        </div>
                        <p class="text-gray-400 text-sm">
                            © {{ date('Y') }} BNI Eagles. All rights reserved.
                        </p>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>