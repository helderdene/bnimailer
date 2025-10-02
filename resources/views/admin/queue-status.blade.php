<x-layouts.app>
    <div class="max-w-7xl mx-auto">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Queue Status</h1>
            <p class="text-gray-500 mt-1">Monitor and manage your email queue jobs</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Queue Health Widget -->
            <div class="lg:col-span-2">
                @livewire('queue-health-widget')
            </div>

            <!-- Queue Commands -->
            <div class="bg-white rounded-lg shadow-sm border border-zinc-200 p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Queue Management</h3>

                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-600 mb-2">Process pending jobs:</p>
                        <code class="block bg-gray-100 p-2 rounded text-xs">php artisan queue:work --stop-when-empty</code>
                    </div>

                    <div>
                        <p class="text-sm text-gray-600 mb-2">Retry failed jobs:</p>
                        <code class="block bg-gray-100 p-2 rounded text-xs">php artisan queue:retry all</code>
                    </div>

                    <div>
                        <p class="text-sm text-gray-600 mb-2">Monitor queue health:</p>
                        <code class="block bg-gray-100 p-2 rounded text-xs">php artisan queue:monitor</code>
                    </div>
                </div>
            </div>
        </div>

        <!-- Queue Monitor Output -->
        <div class="mt-6 bg-white rounded-lg shadow-sm border border-zinc-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Queue Monitor Output</h3>
            <div class="bg-gray-900 rounded-lg p-4 text-green-400 font-mono text-sm">
                <pre>{{ shell_exec('php artisan queue:monitor 2>&1') }}</pre>
            </div>
        </div>
    </div>
</x-layouts.app>