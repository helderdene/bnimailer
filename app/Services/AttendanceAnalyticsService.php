<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class AttendanceAnalyticsService
{
    private int $cacheMinutes = 60; // 1 hour cache

    /**
     * Get overall attendance metrics
     */
    public function getOverallMetrics(string $startDate, string $endDate): array
    {
        $cacheKey = $this->getCacheKey('overall', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate) {
            $stats = DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$startDate, $endDate])
                ->selectRaw('
                    COUNT(*) as total_events,
                    SUM(total_participants) as total_participants,
                    SUM(attended_count) as total_attended,
                    SUM(did_not_attend_count) as total_did_not_attend,
                    AVG(attendance_rate) as average_attendance_rate
                ')
                ->first();

            return [
                'total_events' => $stats->total_events ?? 0,
                'total_participants' => $stats->total_participants ?? 0,
                'total_attended' => $stats->total_attended ?? 0,
                'total_did_not_attend' => $stats->total_did_not_attend ?? 0,
                'average_attendance_rate' => round($stats->average_attendance_rate ?? 0, 1),
            ];
        });
    }

    /**
     * Get monthly attendance trends
     */
    public function getMonthlyTrends(string $startDate, string $endDate): Collection
    {
        $cacheKey = $this->getCacheKey('monthly_trends', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate) {
            // Get all monthly trends and filter in PHP for SQLite compatibility
            $trends = DB::table('monthly_attendance_trends')
                ->orderBy('month')
                ->get();

            // Filter by date range
            $filtered = $trends->filter(function ($item) use ($startDate, $endDate) {
                $monthDate = Carbon::parse($item->month . '-01');
                $start = Carbon::parse($startDate);
                $end = Carbon::parse($endDate);
                return $monthDate->between($start, $end);
            });

            return $filtered->map(function ($item) {
                $item->month_label = Carbon::parse($item->month . '-01')->format('M Y');
                return $item;
            });
        });
    }

    /**
     * Get top performing events by attendance rate
     */
    public function getTopEvents(string $startDate, string $endDate, int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey('top_events', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate, $limit) {
            return DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$startDate, $endDate])
                ->orderByDesc('attendance_rate')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get events with lowest attendance
     */
    public function getLowestAttendanceEvents(string $startDate, string $endDate, int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey('lowest_events', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate, $limit) {
            return DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$startDate, $endDate])
                ->where('total_participants', '>', 0) // Exclude events with no participants
                ->orderBy('attendance_rate')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get top participants by attendance
     */
    public function getTopParticipants(int $limit = 10): Collection
    {
        $cacheKey = $this->getCacheKey('top_participants', '', '');

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($limit) {
            return DB::table('participant_engagement')
                ->orderByDesc('events_attended')
                ->orderByDesc('personal_attendance_rate')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get attendance by day of week
     */
    public function getAttendanceByDayOfWeek(string $startDate, string $endDate): Collection
    {
        $cacheKey = $this->getCacheKey('day_of_week', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate) {
            $driver = DB::connection()->getDriverName();

            if ($driver === 'mysql') {
                return DB::table('attendance_statistics')
                    ->where('status', 'completed')
                    ->whereBetween('event_date', [$startDate, $endDate])
                    ->selectRaw('
                        DAYOFWEEK(event_date) as day_number,
                        DAYNAME(event_date) as day_name,
                        COUNT(*) as event_count,
                        AVG(attendance_rate) as avg_attendance_rate
                    ')
                    ->groupBy('day_number', 'day_name')
                    ->orderBy('day_number')
                    ->get();
            } else {
                // SQLite version
                return DB::table('attendance_statistics')
                    ->where('status', 'completed')
                    ->whereBetween('event_date', [$startDate, $endDate])
                    ->selectRaw("
                        strftime('%w', event_date) as day_number,
                        CASE strftime('%w', event_date)
                            WHEN '0' THEN 'Sunday'
                            WHEN '1' THEN 'Monday'
                            WHEN '2' THEN 'Tuesday'
                            WHEN '3' THEN 'Wednesday'
                            WHEN '4' THEN 'Thursday'
                            WHEN '5' THEN 'Friday'
                            WHEN '6' THEN 'Saturday'
                        END as day_name,
                        COUNT(*) as event_count,
                        AVG(attendance_rate) as avg_attendance_rate
                    ")
                    ->groupBy('day_number', 'day_name')
                    ->orderBy('day_number')
                    ->get();
            }
        });
    }

    /**
     * Calculate attendance growth rate
     */
    public function getGrowthRate(string $startDate, string $endDate): float
    {
        $cacheKey = $this->getCacheKey('growth_rate', $startDate, $endDate);

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($startDate, $endDate) {
            $midPoint = Carbon::parse($startDate)->addDays(
                Carbon::parse($startDate)->diffInDays(Carbon::parse($endDate)) / 2
            )->format('Y-m-d');

            $firstHalf = DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$startDate, $midPoint])
                ->avg('attendance_rate') ?? 0;

            $secondHalf = DB::table('attendance_statistics')
                ->where('status', 'completed')
                ->whereBetween('event_date', [$midPoint, $endDate])
                ->avg('attendance_rate') ?? 0;

            if ($firstHalf == 0) {
                return 0;
            }

            return round((($secondHalf - $firstHalf) / $firstHalf) * 100, 1);
        });
    }

    /**
     * Format data for Chart.js
     */
    public function getChartData(string $startDate, string $endDate): array
    {
        $monthlyTrends = $this->getMonthlyTrends($startDate, $endDate);

        return [
            'labels' => $monthlyTrends->pluck('month_label')->toArray(),
            'datasets' => [
                [
                    'label' => 'Attendance Rate (%)',
                    'data' => $monthlyTrends->pluck('avg_attendance_rate')->toArray(),
                    'backgroundColor' => 'rgba(59, 130, 246, 0.2)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'borderWidth' => 2,
                    'tension' => 0.4,
                ],
                [
                    'label' => 'Total Events',
                    'data' => $monthlyTrends->pluck('total_events')->toArray(),
                    'backgroundColor' => 'rgba(16, 185, 129, 0.2)',
                    'borderColor' => 'rgb(16, 185, 129)',
                    'borderWidth' => 2,
                    'tension' => 0.4,
                    'yAxisID' => 'y1',
                ],
            ],
        ];
    }

    /**
     * Get participant trend data
     */
    public function getParticipantTrendData(string $startDate, string $endDate): array
    {
        $monthlyTrends = $this->getMonthlyTrends($startDate, $endDate);

        return [
            'labels' => $monthlyTrends->pluck('month_label')->toArray(),
            'datasets' => [
                [
                    'label' => 'Total Participants',
                    'data' => $monthlyTrends->pluck('total_participants')->toArray(),
                    'backgroundColor' => 'rgba(251, 146, 60, 0.2)',
                    'borderColor' => 'rgb(251, 146, 60)',
                    'borderWidth' => 2,
                    'fill' => true,
                ],
                [
                    'label' => 'Attended',
                    'data' => $monthlyTrends->pluck('total_attended')->toArray(),
                    'backgroundColor' => 'rgba(34, 197, 94, 0.2)',
                    'borderColor' => 'rgb(34, 197, 94)',
                    'borderWidth' => 2,
                    'fill' => true,
                ],
            ],
        ];
    }

    /**
     * Clear all analytics cache
     */
    public function clearCache(): void
    {
        // Clear cache by pattern
        $patterns = [
            'analytics_overall_*',
            'analytics_monthly_trends_*',
            'analytics_top_events_*',
            'analytics_lowest_events_*',
            'analytics_top_participants_*',
            'analytics_day_of_week_*',
            'analytics_growth_rate_*',
        ];

        // Clear cache by pattern - using database cache, we'll flush all analytics keys
        foreach ($patterns as $pattern) {
            // Since we're using database cache driver, we can't search by pattern
            // Instead, we'll just flush the entire cache or specific tagged caches
            Cache::flush();
            break; // Just flush once
        }

        // Also clear database cache table
        DB::table('attendance_analytics_cache')
            ->where('expires_at', '<', now())
            ->delete();
    }

    /**
     * Generate cache key
     */
    private function getCacheKey(string $type, string $startDate, string $endDate): string
    {
        return "analytics_{$type}_{$startDate}_{$endDate}";
    }

    /**
     * Save to database cache
     */
    public function saveToDatabaseCache(string $key, string $type, array $data, string $startDate, string $endDate): void
    {
        DB::table('attendance_analytics_cache')->updateOrInsert(
            ['cache_key' => $key],
            [
                'metric_type' => $type,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'data' => json_encode($data),
                'expires_at' => now()->addMinutes($this->cacheMinutes),
                'updated_at' => now(),
            ]
        );
    }

    /**
     * Get from database cache
     */
    public function getFromDatabaseCache(string $key): ?array
    {
        $cached = DB::table('attendance_analytics_cache')
            ->where('cache_key', $key)
            ->where('expires_at', '>', now())
            ->first();

        if ($cached) {
            return json_decode($cached->data, true);
        }

        return null;
    }
}