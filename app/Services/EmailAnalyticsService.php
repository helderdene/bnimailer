<?php

namespace App\Services;

use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Event;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class EmailAnalyticsService
{
    /**
     * Track email sent event.
     */
    public function trackEmailSent(array $data): EmailLog
    {
        return EmailLog::create([
            'event_id' => $data['event_id'],
            'client_id' => $data['client_id'],
            'email_type' => $data['email_type'],
            'recipient_email' => $data['recipient_email'],
            'subject' => $data['subject'],
            'status' => 'sent',
            'sent_at' => now(),
            'metadata' => $data['metadata'] ?? [],
        ]);
    }

    /**
     * Track email delivery status.
     */
    public function trackDelivery(EmailLog $emailLog, string $status, array $metadata = []): void
    {
        $emailLog->update([
            'status' => $status,
            'delivered_at' => $status === 'delivered' ? now() : null,
            'failed_at' => $status === 'failed' ? now() : null,
            'metadata' => array_merge($emailLog->metadata ?? [], $metadata),
        ]);
    }

    /**
     * Track email open.
     */
    public function trackOpen(EmailLog $emailLog): void
    {
        if (!$emailLog->opened_at) {
            $emailLog->update([
                'opened_at' => now(),
                'open_count' => 1,
            ]);
        } else {
            $emailLog->increment('open_count');
        }
    }

    /**
     * Track email click.
     */
    public function trackClick(EmailLog $emailLog, string $url): void
    {
        if (!$emailLog->clicked_at) {
            $emailLog->update([
                'clicked_at' => now(),
                'click_count' => 1,
            ]);
        } else {
            $emailLog->increment('click_count');
        }

        // Store clicked URLs in metadata
        $metadata = $emailLog->metadata ?? [];
        $metadata['clicked_urls'] = $metadata['clicked_urls'] ?? [];
        if (!in_array($url, $metadata['clicked_urls'])) {
            $metadata['clicked_urls'][] = $url;
            $emailLog->update(['metadata' => $metadata]);
        }
    }

    /**
     * Get email statistics for an event.
     */
    public function getEventStatistics(Event $event): array
    {
        $cacheKey = "email_stats_event_{$event->id}";

        return Cache::remember($cacheKey, 300, function () use ($event) {
            $logs = EmailLog::where('event_id', $event->id)->get();

            return [
                'total_sent' => $logs->count(),
                'delivered' => $logs->where('status', 'delivered')->count(),
                'failed' => $logs->where('status', 'failed')->count(),
                'bounced' => $logs->where('status', 'bounced')->count(),
                'opened' => $logs->whereNotNull('opened_at')->count(),
                'clicked' => $logs->whereNotNull('clicked_at')->count(),
                'open_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('opened_at')->count() / $logs->count()) * 100, 2)
                    : 0,
                'click_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('clicked_at')->count() / $logs->count()) * 100, 2)
                    : 0,
                'delivery_rate' => $logs->count() > 0
                    ? round(($logs->where('status', 'delivered')->count() / $logs->count()) * 100, 2)
                    : 0,
                'by_type' => $this->getStatsByType($logs),
            ];
        });
    }

    /**
     * Get statistics grouped by email type.
     */
    private function getStatsByType(Collection $logs): array
    {
        $types = $logs->groupBy('email_type');
        $stats = [];

        foreach ($types as $type => $typeLogs) {
            $stats[$type] = [
                'sent' => $typeLogs->count(),
                'delivered' => $typeLogs->where('status', 'delivered')->count(),
                'opened' => $typeLogs->whereNotNull('opened_at')->count(),
                'clicked' => $typeLogs->whereNotNull('clicked_at')->count(),
                'open_rate' => $typeLogs->count() > 0
                    ? round(($typeLogs->whereNotNull('opened_at')->count() / $typeLogs->count()) * 100, 2)
                    : 0,
            ];
        }

        return $stats;
    }

    /**
     * Get campaign statistics.
     */
    public function getCampaignStatistics(EmailCampaign $campaign): array
    {
        $logs = EmailLog::where('event_id', $campaign->event_id)
            ->where('email_type', $this->mapCampaignTypeToEmailType($campaign->campaign_type))
            ->get();

        return [
            'campaign_id' => $campaign->id,
            'campaign_type' => $campaign->campaign_type,
            'status' => $campaign->status,
            'scheduled_at' => $campaign->scheduled_at,
            'processed_at' => $campaign->processed_at,
            'total_recipients' => $logs->count(),
            'sent' => $logs->where('status', 'sent')->count(),
            'delivered' => $logs->where('status', 'delivered')->count(),
            'failed' => $logs->where('status', 'failed')->count(),
            'opened' => $logs->whereNotNull('opened_at')->count(),
            'clicked' => $logs->whereNotNull('clicked_at')->count(),
            'metrics' => [
                'delivery_rate' => $logs->count() > 0
                    ? round(($logs->where('status', 'delivered')->count() / $logs->count()) * 100, 2)
                    : 0,
                'open_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('opened_at')->count() / $logs->count()) * 100, 2)
                    : 0,
                'click_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('clicked_at')->count() / $logs->count()) * 100, 2)
                    : 0,
            ],
        ];
    }

    /**
     * Get global email statistics.
     */
    public function getGlobalStatistics(Carbon $startDate = null, Carbon $endDate = null): array
    {
        $query = EmailLog::query();

        if ($startDate) {
            $query->where('sent_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('sent_at', '<=', $endDate);
        }

        $logs = $query->get();

        return [
            'period' => [
                'start' => $startDate?->format('Y-m-d'),
                'end' => $endDate?->format('Y-m-d'),
            ],
            'summary' => [
                'total_sent' => $logs->count(),
                'delivered' => $logs->where('status', 'delivered')->count(),
                'failed' => $logs->where('status', 'failed')->count(),
                'bounced' => $logs->where('status', 'bounced')->count(),
                'opened' => $logs->whereNotNull('opened_at')->count(),
                'clicked' => $logs->whereNotNull('clicked_at')->count(),
            ],
            'rates' => [
                'delivery_rate' => $logs->count() > 0
                    ? round(($logs->where('status', 'delivered')->count() / $logs->count()) * 100, 2)
                    : 0,
                'open_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('opened_at')->count() / $logs->count()) * 100, 2)
                    : 0,
                'click_rate' => $logs->count() > 0
                    ? round(($logs->whereNotNull('clicked_at')->count() / $logs->count()) * 100, 2)
                    : 0,
                'bounce_rate' => $logs->count() > 0
                    ? round(($logs->where('status', 'bounced')->count() / $logs->count()) * 100, 2)
                    : 0,
            ],
            'by_type' => $this->getStatsByType($logs),
            'top_performing' => $this->getTopPerformingEmails($logs),
        ];
    }

    /**
     * Get participant email engagement.
     */
    public function getParticipantEngagement(Client $client): array
    {
        $logs = EmailLog::where('client_id', $client->id)
            ->orderBy('sent_at', 'desc')
            ->get();

        return [
            'participant' => [
                'id' => $client->id,
                'name' => $client->name,
                'email' => $client->email,
            ],
            'summary' => [
                'total_received' => $logs->count(),
                'opened' => $logs->whereNotNull('opened_at')->count(),
                'clicked' => $logs->whereNotNull('clicked_at')->count(),
                'engagement_score' => $this->calculateEngagementScore($logs),
            ],
            'recent_emails' => $logs->take(10)->map(function ($log) {
                return [
                    'id' => $log->id,
                    'type' => $log->email_type,
                    'subject' => $log->subject,
                    'sent_at' => $log->sent_at,
                    'status' => $log->status,
                    'opened' => !is_null($log->opened_at),
                    'clicked' => !is_null($log->clicked_at),
                ];
            }),
            'engagement_timeline' => $this->getEngagementTimeline($logs),
        ];
    }

    /**
     * Calculate engagement score for a participant.
     */
    private function calculateEngagementScore(Collection $logs): float
    {
        if ($logs->isEmpty()) {
            return 0;
        }

        $score = 0;
        $weights = [
            'opened' => 30,
            'clicked' => 50,
            'recent' => 20,
        ];

        // Calculate open rate contribution
        $openRate = $logs->whereNotNull('opened_at')->count() / $logs->count();
        $score += $openRate * $weights['opened'];

        // Calculate click rate contribution
        $clickRate = $logs->whereNotNull('clicked_at')->count() / $logs->count();
        $score += $clickRate * $weights['clicked'];

        // Recency factor (emails in last 30 days)
        $recentLogs = $logs->where('sent_at', '>=', now()->subDays(30));
        if ($recentLogs->isNotEmpty()) {
            $recentEngagement = $recentLogs->whereNotNull('opened_at')->count() / $recentLogs->count();
            $score += $recentEngagement * $weights['recent'];
        }

        return round($score, 2);
    }

    /**
     * Get engagement timeline for visualization.
     */
    private function getEngagementTimeline(Collection $logs): array
    {
        $timeline = [];
        $grouped = $logs->groupBy(function ($log) {
            return $log->sent_at ? $log->sent_at->format('Y-m') : 'unknown';
        });

        foreach ($grouped as $month => $monthLogs) {
            $timeline[] = [
                'month' => $month,
                'sent' => $monthLogs->count(),
                'opened' => $monthLogs->whereNotNull('opened_at')->count(),
                'clicked' => $monthLogs->whereNotNull('clicked_at')->count(),
            ];
        }

        return $timeline;
    }

    /**
     * Get top performing emails.
     */
    private function getTopPerformingEmails(Collection $logs, int $limit = 5): array
    {
        return $logs->whereNotNull('opened_at')
            ->sortByDesc('open_count')
            ->take($limit)
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'subject' => $log->subject,
                    'type' => $log->email_type,
                    'sent_at' => $log->sent_at,
                    'open_count' => $log->open_count,
                    'click_count' => $log->click_count,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Map campaign type to email type.
     */
    private function mapCampaignTypeToEmailType(string $campaignType): string
    {
        $mapping = [
            'reminder_5day' => 'reminder',
            'reminder_1day' => 'reminder',
            'attendance_based' => 'follow_up',
            'follow_up' => 'follow_up',
        ];

        return $mapping[$campaignType] ?? $campaignType;
    }

    /**
     * Generate analytics report.
     */
    public function generateReport(array $filters = []): array
    {
        $startDate = isset($filters['start_date'])
            ? Carbon::parse($filters['start_date'])
            : now()->subMonth();

        $endDate = isset($filters['end_date'])
            ? Carbon::parse($filters['end_date'])
            : now();

        $eventId = $filters['event_id'] ?? null;
        $emailType = $filters['email_type'] ?? null;

        $query = EmailLog::whereBetween('sent_at', [$startDate, $endDate]);

        if ($eventId) {
            $query->where('event_id', $eventId);
        }
        if ($emailType) {
            $query->where('email_type', $emailType);
        }

        $logs = $query->get();

        return [
            'filters' => [
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'event_id' => $eventId,
                'email_type' => $emailType,
            ],
            'statistics' => $this->calculateStatistics($logs),
            'daily_breakdown' => $this->getDailyBreakdown($logs),
            'hourly_distribution' => $this->getHourlyDistribution($logs),
        ];
    }

    /**
     * Calculate statistics for a set of email logs.
     */
    private function calculateStatistics(Collection $logs): array
    {
        return [
            'total_sent' => $logs->count(),
            'unique_recipients' => $logs->unique('recipient_email')->count(),
            'delivered' => $logs->where('status', 'delivered')->count(),
            'failed' => $logs->where('status', 'failed')->count(),
            'bounced' => $logs->where('status', 'bounced')->count(),
            'opened' => $logs->whereNotNull('opened_at')->count(),
            'clicked' => $logs->whereNotNull('clicked_at')->count(),
            'avg_open_time' => $this->calculateAverageOpenTime($logs),
            'delivery_rate' => $logs->count() > 0
                ? round(($logs->where('status', 'delivered')->count() / $logs->count()) * 100, 2)
                : 0,
            'open_rate' => $logs->count() > 0
                ? round(($logs->whereNotNull('opened_at')->count() / $logs->count()) * 100, 2)
                : 0,
            'click_rate' => $logs->count() > 0
                ? round(($logs->whereNotNull('clicked_at')->count() / $logs->count()) * 100, 2)
                : 0,
        ];
    }

    /**
     * Calculate average time to open email.
     */
    private function calculateAverageOpenTime(Collection $logs): ?string
    {
        $openedLogs = $logs->whereNotNull('opened_at');

        if ($openedLogs->isEmpty()) {
            return null;
        }

        $totalMinutes = 0;
        $count = 0;

        foreach ($openedLogs as $log) {
            if ($log->sent_at && $log->opened_at) {
                $totalMinutes += $log->sent_at->diffInMinutes($log->opened_at);
                $count++;
            }
        }

        if ($count === 0) {
            return null;
        }

        $avgMinutes = $totalMinutes / $count;

        if ($avgMinutes < 60) {
            return round($avgMinutes) . ' minutes';
        } elseif ($avgMinutes < 1440) {
            return round($avgMinutes / 60, 1) . ' hours';
        } else {
            return round($avgMinutes / 1440, 1) . ' days';
        }
    }

    /**
     * Get daily breakdown of email activity.
     */
    private function getDailyBreakdown(Collection $logs): array
    {
        $breakdown = [];
        $grouped = $logs->groupBy(function ($log) {
            return $log->sent_at->format('Y-m-d');
        });

        foreach ($grouped as $date => $dayLogs) {
            $breakdown[] = [
                'date' => $date,
                'sent' => $dayLogs->count(),
                'delivered' => $dayLogs->where('status', 'delivered')->count(),
                'opened' => $dayLogs->whereNotNull('opened_at')->count(),
                'clicked' => $dayLogs->whereNotNull('clicked_at')->count(),
            ];
        }

        return $breakdown;
    }

    /**
     * Get hourly distribution of email opens.
     */
    private function getHourlyDistribution(Collection $logs): array
    {
        $distribution = array_fill(0, 24, 0);
        $openedLogs = $logs->whereNotNull('opened_at');

        foreach ($openedLogs as $log) {
            $hour = $log->opened_at->hour;
            $distribution[$hour]++;
        }

        return $distribution;
    }

    /**
     * Clear analytics cache.
     */
    public function clearCache(Event $event = null): void
    {
        if ($event) {
            Cache::forget("email_stats_event_{$event->id}");
        } else {
            // Clear all analytics cache
            Cache::flush();
        }
    }
}