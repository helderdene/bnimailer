<?php

use Livewire\Volt\Component;
use Illuminate\Support\Facades\DB;

new class extends Component {
    public string $status = 'running';
    public int $pendingJobs = 0;
    public int $failedJobs = 0;
    public int $processedToday = 0;
    public array $queueStats = [];

    public function mount(): void
    {
        $this->loadQueueHealth();
    }

    public function loadQueueHealth(): void
    {
        try {
            // Get pending jobs count
            $this->pendingJobs = DB::table('jobs')->count();

            // Get failed jobs count
            $this->failedJobs = DB::table('failed_jobs')->count();

            // Get jobs processed today (we don't have exact count without Horizon, so estimate from email logs)
            $this->processedToday = DB::table('email_logs')
                ->whereDate('created_at', today())
                ->where('status', 'sent')
                ->count();

            // Get queue breakdown
            $queueBreakdown = DB::table('jobs')
                ->select('queue', DB::raw('COUNT(*) as count'))
                ->groupBy('queue')
                ->get();

            $this->queueStats = $queueBreakdown->map(function ($queue) {
                return [
                    'name' => $queue->queue,
                    'pending' => $queue->count
                ];
            })->toArray();

            // Determine status
            if ($this->failedJobs > 10) {
                $this->status = 'warning';
            } elseif ($this->pendingJobs > 100) {
                $this->status = 'busy';
            } else {
                $this->status = 'healthy';
            }
        } catch (\Exception $e) {
            $this->status = 'error';
        }
    }

    public function refreshHealth(): void
    {
        $this->loadQueueHealth();
    }
}; ?>

<div class="bg-white rounded-lg shadow-sm border border-zinc-200 p-6">
    <div class="flex items-center justify-between mb-4">
        <div class="flex items-center gap-2">
            <flux:icon name="queue-list" class="w-5 h-5 text-zinc-500" />
            <h3 class="text-lg font-semibold text-zinc-900">Queue Status</h3>
        </div>

        <div class="flex items-center gap-2">
            <flux:badge
                :color="match($status) {
                    'healthy' => 'green',
                    'busy' => 'yellow',
                    'warning' => 'orange',
                    'error' => 'red',
                    default => 'zinc'
                }"
                size="sm"
            >
                {{ ucfirst($status) }}
            </flux:badge>

            <flux:button size="xs" variant="ghost" wire:click="refreshHealth">
                <flux:icon name="arrow-path" class="w-3 h-3" wire:loading.class="animate-spin" />
            </flux:button>
        </div>
    </div>

    <div class="grid grid-cols-3 gap-4 mb-4">
        <div>
            <div class="text-2xl font-bold text-zinc-900">{{ number_format($pendingJobs) }}</div>
            <div class="text-xs text-zinc-500">Pending</div>
        </div>

        <div>
            <div class="text-2xl font-bold {{ $failedJobs > 0 ? 'text-red-600' : 'text-zinc-900' }}">
                {{ number_format($failedJobs) }}
            </div>
            <div class="text-xs text-zinc-500">Failed</div>
        </div>

        <div>
            <div class="text-2xl font-bold text-green-600">{{ number_format($processedToday) }}</div>
            <div class="text-xs text-zinc-500">Sent Today</div>
        </div>
    </div>

    @if(count($queueStats) > 0)
        <div class="space-y-2">
            <h4 class="text-sm font-medium text-zinc-700">Queue Breakdown</h4>
            <div class="space-y-1">
                @foreach($queueStats as $queue)
                    <div class="flex items-center justify-between py-1 text-sm">
                        <span class="font-medium text-zinc-700">{{ $queue['name'] }}</span>
                        <span class="text-xs text-zinc-500">{{ $queue['pending'] }} jobs</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <button wire:click="$dispatch('openModal', 'queue-monitor')" class="text-sm text-blue-600 hover:text-blue-700">
            View Details →
        </button>

        @if($failedJobs > 0)
            <span class="text-sm text-red-600">
                {{ $failedJobs }} failed {{ Str::plural('job', $failedJobs) }}
            </span>
        @endif
    </div>
</div>