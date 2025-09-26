<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AttendanceAnalyticsService;
use Carbon\Carbon;

class WarmAttendanceCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:warm-cache
                            {--months=6 : Number of months to warm cache for}
                            {--force : Force cache refresh even if already cached}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm the attendance analytics cache for better performance';

    protected AttendanceAnalyticsService $analyticsService;

    /**
     * Create a new command instance.
     */
    public function __construct(AttendanceAnalyticsService $analyticsService)
    {
        parent::__construct();
        $this->analyticsService = $analyticsService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $months = $this->option('months');
        $force = $this->option('force');

        $this->info('Starting attendance cache warming...');

        $endDate = now()->format('Y-m-d');
        $startDate = now()->subMonths($months)->format('Y-m-d');

        if ($force) {
            $this->info('Force flag detected. Clearing existing cache...');
            $this->analyticsService->clearCache();
        }

        $this->info("Warming cache for period: {$startDate} to {$endDate}");

        $progressBar = $this->output->createProgressBar(8);
        $progressBar->start();

        // Warm overall metrics
        $this->analyticsService->getOverallMetrics($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Overall metrics cached');

        // Warm monthly trends
        $this->analyticsService->getMonthlyTrends($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Monthly trends cached');

        // Warm top events
        $this->analyticsService->getTopEvents($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Top events cached');

        // Warm lowest attendance events
        $this->analyticsService->getLowestAttendanceEvents($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Lowest attendance events cached');

        // Warm top participants
        $this->analyticsService->getTopParticipants();
        $progressBar->advance();
        $this->info(' Top participants cached');

        // Warm attendance by day of week
        $this->analyticsService->getAttendanceByDayOfWeek($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Day of week analytics cached');

        // Warm growth rate
        $this->analyticsService->getGrowthRate($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Growth rate cached');

        // Warm chart data
        $this->analyticsService->getChartData($startDate, $endDate);
        $progressBar->advance();
        $this->info(' Chart data cached');

        $progressBar->finish();
        $this->newLine();

        $this->info('✅ Attendance cache warming completed successfully!');

        // Show cache statistics
        $this->table(
            ['Metric', 'Status'],
            [
                ['Overall Metrics', '✓ Cached'],
                ['Monthly Trends', '✓ Cached'],
                ['Top Events', '✓ Cached'],
                ['Lowest Attendance', '✓ Cached'],
                ['Top Participants', '✓ Cached'],
                ['Day of Week', '✓ Cached'],
                ['Growth Rate', '✓ Cached'],
                ['Chart Data', '✓ Cached'],
            ]
        );

        return Command::SUCCESS;
    }
}