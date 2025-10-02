<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\QueueAlertMail;

class QueueMonitor extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'queue:monitor
                            {--alert : Send email alerts if thresholds are exceeded}
                            {--json : Output stats as JSON}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor queue health for shared hosting environments without Redis';

    /**
     * Threshold configurations
     */
    protected $thresholds = [
        'max_queue_size' => 1000,
        'max_failed_jobs' => 100,
        'max_oldest_job_minutes' => 60,
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $stats = $this->gatherStatistics();
        $alerts = $this->checkThresholds($stats);

        if ($this->option('json')) {
            $this->outputJson($stats, $alerts);
        } else {
            $this->outputTable($stats, $alerts);
        }

        if ($this->option('alert') && !empty($alerts)) {
            $this->sendAlerts($alerts, $stats);
        }

        return empty($alerts) ? 0 : 1;
    }

    /**
     * Gather queue statistics from database
     */
    protected function gatherStatistics(): array
    {
        $stats = [];

        // Get pending jobs count
        $stats['pending_jobs'] = DB::table('jobs')->count();

        // Get failed jobs count
        $stats['failed_jobs'] = DB::table('failed_jobs')->count();

        // Get oldest job age
        $oldestJob = DB::table('jobs')
            ->orderBy('created_at', 'asc')
            ->first();

        if ($oldestJob) {
            try {
                // Handle both timestamp and datetime formats
                if (is_numeric($oldestJob->created_at)) {
                    // Unix timestamp
                    $created = new \DateTime();
                    $created->setTimestamp((int)$oldestJob->created_at);
                } else {
                    // Datetime string
                    $created = new \DateTime($oldestJob->created_at);
                }
                $now = new \DateTime();
                $diff = $now->diff($created);
                $stats['oldest_job_minutes'] = ($diff->days * 24 * 60) + ($diff->h * 60) + $diff->i;
                $stats['oldest_job_id'] = $oldestJob->id;
            } catch (\Exception $e) {
                // If date parsing fails, just report as unknown
                $stats['oldest_job_minutes'] = 'Unknown';
                $stats['oldest_job_id'] = $oldestJob->id;
            }
        } else {
            $stats['oldest_job_minutes'] = 0;
            $stats['oldest_job_id'] = null;
        }

        // Get jobs by queue
        $stats['jobs_by_queue'] = DB::table('jobs')
            ->select('queue', DB::raw('COUNT(*) as count'))
            ->groupBy('queue')
            ->pluck('count', 'queue')
            ->toArray();

        // Get recent job throughput (last hour)
        $stats['jobs_last_hour'] = DB::table('jobs')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        // Get failed jobs from last 24 hours
        $stats['failed_last_24h'] = DB::table('failed_jobs')
            ->where('failed_at', '>=', now()->subDay())
            ->count();

        // Get retry attempts
        $stats['high_retry_jobs'] = DB::table('jobs')
            ->where('attempts', '>', 2)
            ->count();

        // Database queue table size (for monitoring)
        // Only check table size for MySQL/MariaDB
        if (config('database.default') === 'mysql') {
            try {
                $tableInfo = DB::select("
                    SELECT
                        COUNT(*) as row_count,
                        ROUND(((data_length + index_length) / 1024 / 1024), 2) as size_mb
                    FROM information_schema.TABLES
                    WHERE table_schema = DATABASE()
                        AND table_name = 'jobs'
                ");
                $stats['jobs_table_size'] = $tableInfo[0] ?? (object)['row_count' => 0, 'size_mb' => 0];
            } catch (\Exception $e) {
                $stats['jobs_table_size'] = (object)['row_count' => $stats['pending_jobs'], 'size_mb' => 'N/A'];
            }
        } else {
            // For SQLite and other databases, just show row count
            $stats['jobs_table_size'] = (object)['row_count' => $stats['pending_jobs'], 'size_mb' => 'N/A'];
        }

        $stats['timestamp'] = now()->toDateTimeString();

        return $stats;
    }

    /**
     * Check if any thresholds are exceeded
     */
    protected function checkThresholds(array $stats): array
    {
        $alerts = [];

        if ($stats['pending_jobs'] > $this->thresholds['max_queue_size']) {
            $alerts[] = [
                'type' => 'queue_size',
                'message' => sprintf(
                    'Queue size (%d) exceeds threshold (%d)',
                    $stats['pending_jobs'],
                    $this->thresholds['max_queue_size']
                ),
                'severity' => 'high',
            ];
        }

        if ($stats['failed_jobs'] > $this->thresholds['max_failed_jobs']) {
            $alerts[] = [
                'type' => 'failed_jobs',
                'message' => sprintf(
                    'Failed jobs (%d) exceeds threshold (%d)',
                    $stats['failed_jobs'],
                    $this->thresholds['max_failed_jobs']
                ),
                'severity' => 'medium',
            ];
        }

        if ($stats['oldest_job_minutes'] > $this->thresholds['max_oldest_job_minutes']) {
            $alerts[] = [
                'type' => 'stale_jobs',
                'message' => sprintf(
                    'Oldest job is %d minutes old (threshold: %d minutes)',
                    $stats['oldest_job_minutes'],
                    $this->thresholds['max_oldest_job_minutes']
                ),
                'severity' => 'high',
            ];
        }

        return $alerts;
    }

    /**
     * Output statistics as a table
     */
    protected function outputTable(array $stats, array $alerts): void
    {
        $this->info('Queue Health Status - ' . $stats['timestamp']);
        $this->newLine();

        // Main stats
        $this->table(
            ['Metric', 'Value'],
            [
                ['Pending Jobs', $stats['pending_jobs']],
                ['Failed Jobs', $stats['failed_jobs']],
                ['Oldest Job (minutes)', $stats['oldest_job_minutes']],
                ['Jobs Last Hour', $stats['jobs_last_hour']],
                ['Failed Last 24h', $stats['failed_last_24h']],
                ['High Retry Jobs', $stats['high_retry_jobs']],
            ]
        );

        // Jobs by queue
        if (!empty($stats['jobs_by_queue'])) {
            $this->newLine();
            $this->info('Jobs by Queue:');
            $queueData = [];
            foreach ($stats['jobs_by_queue'] as $queue => $count) {
                $queueData[] = [$queue, $count];
            }
            $this->table(['Queue', 'Count'], $queueData);
        }

        // Alerts
        if (!empty($alerts)) {
            $this->newLine();
            $this->error('⚠️  ALERTS TRIGGERED:');
            foreach ($alerts as $alert) {
                $this->line(sprintf(
                    '  [%s] %s',
                    strtoupper($alert['severity']),
                    $alert['message']
                ));
            }
        } else {
            $this->newLine();
            $this->info('✓ All metrics within normal thresholds');
        }
    }

    /**
     * Output statistics as JSON
     */
    protected function outputJson(array $stats, array $alerts): void
    {
        $output = [
            'status' => empty($alerts) ? 'healthy' : 'unhealthy',
            'timestamp' => $stats['timestamp'],
            'statistics' => $stats,
            'alerts' => $alerts,
            'thresholds' => $this->thresholds,
        ];

        $this->line(json_encode($output, JSON_PRETTY_PRINT));
    }

    /**
     * Send alert emails
     */
    protected function sendAlerts(array $alerts, array $stats): void
    {
        $adminEmail = env('ADMIN_EMAIL', env('MAIL_FROM_ADDRESS'));

        if (!$adminEmail) {
            $this->error('No admin email configured for alerts');
            return;
        }

        try {
            // Create a simple text email with alert details
            $message = "Queue Health Alerts\n";
            $message .= "==================\n\n";

            foreach ($alerts as $alert) {
                $message .= sprintf("[%s] %s\n", strtoupper($alert['severity']), $alert['message']);
            }

            $message .= "\n\nCurrent Statistics:\n";
            $message .= "- Pending Jobs: {$stats['pending_jobs']}\n";
            $message .= "- Failed Jobs: {$stats['failed_jobs']}\n";
            $message .= "- Oldest Job: {$stats['oldest_job_minutes']} minutes\n";
            $message .= "\nTimestamp: {$stats['timestamp']}\n";

            Mail::raw($message, function ($mail) use ($adminEmail) {
                $mail->to($adminEmail)
                     ->subject('[Queue Alert] Health Check Failed - ' . config('app.name'));
            });

            $this->info('Alert email sent to: ' . $adminEmail);

            // Also log the alerts
            Log::warning('Queue health alerts triggered', [
                'alerts' => $alerts,
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            $this->error('Failed to send alert email: ' . $e->getMessage());
            Log::error('Failed to send queue alert email', ['error' => $e->getMessage()]);
        }
    }
}