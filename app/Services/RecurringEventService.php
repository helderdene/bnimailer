<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EmailJob;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecurringEventService
{
    /**
     * Maximum number of recurrences allowed.
     */
    private const MAX_RECURRENCES = 52;

    /**
     * Valid recurrence patterns.
     */
    private const VALID_PATTERNS = ['none', 'weekly', 'bi-weekly', 'monthly'];

    /**
     * Calculate recurring dates based on pattern.
     */
    public function calculateRecurringDates(Carbon $startDate, Carbon $endDate, string $pattern): Collection
    {
        $dates = collect();
        $currentDate = $startDate->copy();

        // Always include the start date
        $dates->push($currentDate->copy());

        // If no recurrence, return just the start date
        if ($pattern === 'none') {
            return $dates;
        }

        // Calculate subsequent dates based on pattern
        while ($currentDate->lte($endDate) && $dates->count() < self::MAX_RECURRENCES) {
            switch ($pattern) {
                case 'weekly':
                    $currentDate->addWeek();
                    break;

                case 'bi-weekly':
                    $currentDate->addWeeks(2);
                    break;

                case 'monthly':
                    // For monthly recurrence, maintain the same day of week
                    // E.g., First Tuesday of each month
                    $currentDate = $this->getNextMonthSameDayOfWeek($currentDate);
                    break;
            }

            if ($currentDate->lte($endDate)) {
                $dates->push($currentDate->copy());
            }
        }

        return $dates;
    }

    /**
     * Calculate future recurring dates (excluding past dates).
     */
    public function calculateFutureRecurringDates(Carbon $startDate, Carbon $endDate, string $pattern): Collection
    {
        $allDates = $this->calculateRecurringDates($startDate, $endDate, $pattern);
        $today = Carbon::today();

        return $allDates->filter(function ($date) use ($today) {
            return $date->gte($today);
        });
    }

    /**
     * Get the same day of week in the next month.
     * E.g., First Tuesday of next month.
     */
    private function getNextMonthSameDayOfWeek(Carbon $date): Carbon
    {
        $dayOfWeek = $date->dayOfWeek;
        $weekOfMonth = ceil($date->day / 7);

        // Start with the first day of next month
        $nextMonth = $date->copy()->addMonth()->startOfMonth();

        // Find the first occurrence of the same day of week
        while ($nextMonth->dayOfWeek !== $dayOfWeek) {
            $nextMonth->addDay();
        }

        // Add weeks to get to the same week of month
        if ($weekOfMonth > 1) {
            $nextMonth->addWeeks($weekOfMonth - 1);
        }

        // If we've gone into the next month (e.g., 5th Tuesday doesn't exist), use the last occurrence
        if ($nextMonth->month !== $date->copy()->addMonth()->month) {
            $nextMonth->subWeek();
        }

        return $nextMonth;
    }

    /**
     * Validate if a pattern is valid.
     */
    public function isValidPattern(string $pattern): bool
    {
        return in_array($pattern, self::VALID_PATTERNS);
    }

    /**
     * Create recurring events from a parent event.
     */
    public function createRecurringEvents(Event $parentEvent, bool $duplicateParticipants = false): Collection
    {
        if (!$parentEvent->isRecurring()) {
            return collect();
        }

        $startDate = $parentEvent->event_date->copy();
        $endDate = $parentEvent->recurrence_end_date ?? $startDate->copy()->addMonths(3);

        // Calculate all dates except the first (parent event already exists)
        $dates = $this->calculateRecurringDates($startDate, $endDate, $parentEvent->recurrence_pattern)
            ->skip(1); // Skip the first date as it's the parent event

        $events = collect();

        DB::transaction(function () use ($dates, $parentEvent, &$events, $duplicateParticipants) {
            foreach ($dates as $date) {
                $childEvent = $parentEvent->replicate();
                $childEvent->event_date = $date;
                $childEvent->parent_event_id = $parentEvent->id;
                $childEvent->save();

                // Duplicate participants if requested
                if ($duplicateParticipants && $parentEvent->clients()->exists()) {
                    foreach ($parentEvent->clients as $client) {
                        $newClient = $client->replicate();
                        $newClient->event_id = $childEvent->id;
                        $newClient->attendance_status = 'pending'; // Reset attendance to pending
                        $newClient->save();
                    }
                }

                // Schedule email jobs for the child event
                $this->scheduleEmailJobsForEvent($childEvent);

                $events->push($childEvent);
            }
        });

        return $events;
    }

    /**
     * Schedule email jobs for recurring events.
     */
    public function scheduleEmailJobsForRecurringEvents(Collection $events): void
    {
        foreach ($events as $event) {
            $this->scheduleEmailJobsForEvent($event);
        }
    }

    /**
     * Schedule email jobs for a single event.
     */
    private function scheduleEmailJobsForEvent(Event $event): void
    {
        if (!$event->email_campaign_enabled) {
            return;
        }

        // Email jobs will be created per participant when they register
        // For now, we'll only schedule if there are existing participants
        if ($event->clients()->exists()) {
            $emailDates = $event->calculateEmailDates();

            $emailTypes = [
                'welcome' => $emailDates['welcome'],
                'reminder' => $emailDates['reminder'],
                'success' => $emailDates['post_event'], // 'success' is the enum value for post-event
                'follow_up' => $emailDates['follow_up'],
            ];

            foreach ($event->clients as $client) {
                foreach ($emailTypes as $type => $scheduledDate) {
                    EmailJob::create([
                        'event_id' => $event->id,
                        'client_id' => $client->id,
                        'email_type' => $type,
                        'scheduled_date' => $scheduledDate,
                        'recipient_email' => $client->email,
                        'status' => 'pending',
                    ]);
                }
            }
        }
    }

    /**
     * Update child events when parent event is modified.
     */
    public function updateChildEvents(Event $parentEvent, array $updates): void
    {
        // Only update certain fields in child events
        $allowedUpdates = array_intersect_key($updates, array_flip([
            'meeting_link',
            'description',
            'event_time',
            'timezone',
        ]));

        if (empty($allowedUpdates)) {
            return;
        }

        DB::transaction(function () use ($parentEvent, $allowedUpdates) {
            $parentEvent->childEvents()->update($allowedUpdates);

            // Log modification history
            $parentEvent->childEvents->each(function ($child) use ($allowedUpdates) {
                $history = $child->modification_history ?? [];
                $history[] = [
                    'modified_at' => now()->toIso8601String(),
                    'modified_by' => auth()->id(),
                    'changes' => $allowedUpdates,
                    'source' => 'parent_event_update',
                ];

                $child->update([
                    'modification_history' => $history,
                    'last_modified_at' => now(),
                ]);
            });
        });
    }

    /**
     * Cancel recurring events (parent and all children).
     */
    public function cancelRecurringEvents(Event $parentEvent, string $reason): void
    {
        DB::transaction(function () use ($parentEvent, $reason) {
            $eventsToCancel = collect([$parentEvent])->merge($parentEvent->childEvents);

            foreach ($eventsToCancel as $event) {
                $event->update([
                    'is_cancelled' => true,
                    'cancellation_reason' => $reason,
                    'cancelled_at' => now(),
                    'status' => 'cancelled',
                ]);

                // Cancel pending email jobs
                $event->emailJobs()
                    ->where('status', 'pending')
                    ->update(['status' => 'cancelled']);

                // Log the cancellation
                $event->logActivity('event_cancelled', [
                    'reason' => $reason,
                    'cancelled_by' => auth()->id(),
                ]);
            }
        });
    }

    /**
     * Bulk modify recurring events.
     */
    public function bulkModifyRecurringEvents(Event $parentEvent, array $modifications): array
    {
        $results = [
            'modified' => 0,
            'failed' => 0,
            'events' => [],
        ];

        DB::transaction(function () use ($parentEvent, $modifications, &$results) {
            $eventsToModify = collect([$parentEvent])->merge($parentEvent->childEvents);

            foreach ($eventsToModify as $event) {
                try {
                    $event->update($modifications);
                    $results['modified']++;
                    $results['events'][] = $event->id;

                    // Update modification history
                    $history = $event->modification_history ?? [];
                    $history[] = [
                        'modified_at' => now()->toIso8601String(),
                        'modified_by' => auth()->id(),
                        'changes' => $modifications,
                        'source' => 'bulk_modify',
                    ];

                    $event->update([
                        'modification_history' => $history,
                        'last_modified_at' => now(),
                    ]);
                } catch (\Exception $e) {
                    $results['failed']++;
                    Log::error('Failed to modify event', [
                        'event_id' => $event->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        return $results;
    }
}