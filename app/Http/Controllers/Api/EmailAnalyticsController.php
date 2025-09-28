<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\Client;
use App\Services\EmailAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class EmailAnalyticsController extends Controller
{
    protected EmailAnalyticsService $analyticsService;

    public function __construct(EmailAnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * Get global email statistics.
     */
    public function globalStatistics(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
        ]);

        $startDate = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'])
            : now()->subMonth();

        $endDate = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'])
            : now();

        $statistics = $this->analyticsService->getGlobalStatistics($startDate, $endDate);

        return response()->json([
            'data' => $statistics,
        ]);
    }

    /**
     * Get event-specific statistics.
     */
    public function eventStatistics(Event $event): JsonResponse
    {
        $statistics = $this->analyticsService->getEventStatistics($event);

        return response()->json([
            'data' => $statistics,
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'date' => $event->event_date,
            ],
        ]);
    }

    /**
     * Get campaign statistics.
     */
    public function campaignStatistics(EmailCampaign $campaign): JsonResponse
    {
        $statistics = $this->analyticsService->getCampaignStatistics($campaign);

        return response()->json([
            'data' => $statistics,
        ]);
    }

    /**
     * Get participant engagement data.
     */
    public function participantEngagement(Client $client): JsonResponse
    {
        $engagement = $this->analyticsService->getParticipantEngagement($client);

        return response()->json([
            'data' => $engagement,
        ]);
    }

    /**
     * Track email open.
     */
    public function trackOpen(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_log_id' => 'required|exists:email_logs,id',
        ]);

        $emailLog = EmailLog::find($validated['email_log_id']);
        $this->analyticsService->trackOpen($emailLog);

        return response()->json([
            'message' => 'Email open tracked successfully',
        ]);
    }

    /**
     * Track email click.
     */
    public function trackClick(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_log_id' => 'required|exists:email_logs,id',
            'url' => 'required|url',
        ]);

        $emailLog = EmailLog::find($validated['email_log_id']);
        $this->analyticsService->trackClick($emailLog, $validated['url']);

        return response()->json([
            'message' => 'Email click tracked successfully',
        ]);
    }

    /**
     * Track email delivery status.
     */
    public function trackDelivery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email_log_id' => 'required|exists:email_logs,id',
            'status' => 'required|in:delivered,failed,bounced',
            'metadata' => 'sometimes|array',
        ]);

        $emailLog = EmailLog::find($validated['email_log_id']);
        $this->analyticsService->trackDelivery(
            $emailLog,
            $validated['status'],
            $validated['metadata'] ?? []
        );

        return response()->json([
            'message' => 'Delivery status updated successfully',
        ]);
    }

    /**
     * Generate analytics report.
     */
    public function generateReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'event_id' => 'sometimes|exists:events,id',
            'email_type' => 'sometimes|string',
            'format' => 'sometimes|in:json,csv',
        ]);

        $report = $this->analyticsService->generateReport($validated);

        if ($request->input('format') === 'csv') {
            $csv = $this->convertReportToCSV($report);
            return response()->json([
                'csv' => base64_encode($csv),
                'filename' => 'email-analytics-' . now()->format('Y-m-d') . '.csv',
            ]);
        }

        return response()->json([
            'data' => $report,
        ]);
    }

    /**
     * Get email performance by time of day.
     */
    public function performanceByTime(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days' => 'sometimes|integer|min:1|max:365',
        ]);

        $days = $validated['days'] ?? 30;
        $startDate = now()->subDays($days);

        $logs = EmailLog::where('sent_at', '>=', $startDate)
            ->whereNotNull('opened_at')
            ->get();

        $hourlyPerformance = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourlyPerformance[$hour] = [
                'hour' => $hour,
                'opens' => 0,
                'clicks' => 0,
            ];
        }

        foreach ($logs as $log) {
            $hour = $log->opened_at->hour;
            $hourlyPerformance[$hour]['opens']++;

            if ($log->clicked_at) {
                $clickHour = $log->clicked_at->hour;
                $hourlyPerformance[$clickHour]['clicks']++;
            }
        }

        return response()->json([
            'data' => array_values($hourlyPerformance),
            'period' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => now()->format('Y-m-d'),
            ],
        ]);
    }

    /**
     * Get email statistics by type.
     */
    public function statisticsByType(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
        ]);

        $query = EmailLog::query();

        if (isset($validated['start_date'])) {
            $query->where('sent_at', '>=', $validated['start_date']);
        }

        if (isset($validated['end_date'])) {
            $query->where('sent_at', '<=', $validated['end_date']);
        }

        $stats = $query->groupBy('email_type')
            ->selectRaw('
                email_type,
                COUNT(*) as total,
                SUM(CASE WHEN status = "delivered" THEN 1 ELSE 0 END) as delivered,
                SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened,
                SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked
            ')
            ->get()
            ->map(function ($stat) {
                $stat->open_rate = $stat->total > 0
                    ? round(($stat->opened / $stat->total) * 100, 2)
                    : 0;
                $stat->click_rate = $stat->total > 0
                    ? round(($stat->clicked / $stat->total) * 100, 2)
                    : 0;
                return $stat;
            });

        return response()->json([
            'data' => $stats,
        ]);
    }

    /**
     * Get top performing emails.
     */
    public function topPerformingEmails(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'limit' => 'sometimes|integer|min:1|max:50',
            'metric' => 'sometimes|in:opens,clicks,engagement',
        ]);

        $limit = $validated['limit'] ?? 10;
        $metric = $validated['metric'] ?? 'opens';

        $query = EmailLog::whereNotNull('opened_at');

        if ($metric === 'clicks') {
            $query->whereNotNull('clicked_at')
                  ->orderBy('click_count', 'desc');
        } elseif ($metric === 'engagement') {
            $query->orderByRaw('(open_count + click_count * 2) DESC');
        } else {
            $query->orderBy('open_count', 'desc');
        }

        $topEmails = $query->with(['event', 'client'])
            ->limit($limit)
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'subject' => $log->subject,
                    'type' => $log->email_type,
                    'recipient' => $log->recipient_email,
                    'event' => $log->event?->name,
                    'sent_at' => $log->sent_at,
                    'open_count' => $log->open_count,
                    'click_count' => $log->click_count,
                    'engagement_score' => $log->open_count + ($log->click_count * 2),
                ];
            });

        return response()->json([
            'data' => $topEmails,
            'metric' => $metric,
        ]);
    }

    /**
     * Get failed email report.
     */
    public function failedEmails(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after_or_equal:start_date',
            'group_by' => 'sometimes|in:reason,type,event',
        ]);

        $query = EmailLog::whereIn('status', ['failed', 'bounced']);

        if (isset($validated['start_date'])) {
            $query->where('sent_at', '>=', $validated['start_date']);
        }

        if (isset($validated['end_date'])) {
            $query->where('sent_at', '<=', $validated['end_date']);
        }

        $failedEmails = $query->with(['event', 'client'])->get();

        if ($request->input('group_by')) {
            $grouped = $failedEmails->groupBy($request->input('group_by') === 'event' ? 'event_id' : 'email_type');
            $result = [];

            foreach ($grouped as $key => $group) {
                $result[] = [
                    'group' => $key,
                    'count' => $group->count(),
                    'emails' => $group->take(5)->map(function ($log) {
                        return [
                            'id' => $log->id,
                            'recipient' => $log->recipient_email,
                            'status' => $log->status,
                            'sent_at' => $log->sent_at,
                            'metadata' => $log->metadata,
                        ];
                    }),
                ];
            }

            return response()->json(['data' => $result]);
        }

        return response()->json([
            'data' => $failedEmails->map(function ($log) {
                return [
                    'id' => $log->id,
                    'recipient' => $log->recipient_email,
                    'subject' => $log->subject,
                    'type' => $log->email_type,
                    'status' => $log->status,
                    'event' => $log->event?->name,
                    'sent_at' => $log->sent_at,
                    'failed_at' => $log->failed_at,
                    'metadata' => $log->metadata,
                ];
            }),
            'summary' => [
                'total_failed' => $failedEmails->where('status', 'failed')->count(),
                'total_bounced' => $failedEmails->where('status', 'bounced')->count(),
            ],
        ]);
    }

    /**
     * Clear analytics cache.
     */
    public function clearCache(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'event_id' => 'sometimes|exists:events,id',
        ]);

        if (isset($validated['event_id'])) {
            $event = Event::find($validated['event_id']);
            $this->analyticsService->clearCache($event);
            $message = "Cache cleared for event: {$event->name}";
        } else {
            $this->analyticsService->clearCache();
            $message = 'All analytics cache cleared';
        }

        return response()->json([
            'message' => $message,
        ]);
    }

    /**
     * Convert report data to CSV format.
     */
    private function convertReportToCSV(array $report): string
    {
        $output = "Email Analytics Report\n";
        $output .= "Generated: " . now()->format('Y-m-d H:i:s') . "\n";
        $output .= "Period: {$report['filters']['start_date']} to {$report['filters']['end_date']}\n\n";

        $output .= "Summary Statistics\n";
        $output .= "Metric,Value\n";
        foreach ($report['statistics'] as $key => $value) {
            $label = str_replace('_', ' ', ucfirst($key));
            $output .= "{$label},{$value}\n";
        }

        if (isset($report['daily_breakdown'])) {
            $output .= "\nDaily Breakdown\n";
            $output .= "Date,Sent,Delivered,Opened,Clicked\n";
            foreach ($report['daily_breakdown'] as $day) {
                $output .= "{$day['date']},{$day['sent']},{$day['delivered']},{$day['opened']},{$day['clicked']}\n";
            }
        }

        return $output;
    }
}