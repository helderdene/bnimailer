<?php

namespace App\Services;

use App\Jobs\EventNotificationJob;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EventModificationService
{
    /**
     * Modify an event with optional participant notification.
     */
    public function modifyEvent(Event $event, array $modifications, bool $notifyParticipants = true): bool
    {
        // Validate modifications
        $validation = $this->validateModification($event, $modifications);
        if (!$validation['valid']) {
            Log::warning('Event modification validation failed', [
                'event_id' => $event->id,
                'errors' => $validation['errors'],
            ]);
            return false;
        }

        DB::transaction(function () use ($event, $modifications, $notifyParticipants) {
            // Store original values for comparison
            $originalValues = $event->only(array_keys($modifications));

            // Update the event
            $event->update($modifications);

            // Update modification history
            $this->recordModificationHistory($event, $originalValues, $modifications);

            // Reschedule email jobs if date/time changed
            if (isset($modifications['event_date']) || isset($modifications['event_time'])) {
                $this->rescheduleEmailJobs($event);
            }

            // Send notifications if requested
            if ($notifyParticipants && $event->clients()->exists()) {
                $this->sendModificationNotifications($event, $originalValues, $modifications);
            }

            // Log the modification
            $event->logActivity('event_modified', [
                'changes' => $modifications,
                'notify_participants' => $notifyParticipants,
            ]);
        });

        return true;
    }

    /**
     * Cancel an event with optional participant notification.
     */
    public function cancelEvent(Event $event, string $reason, bool $notifyParticipants = true): bool
    {
        // Prevent double cancellation
        if ($event->is_cancelled) {
            return false;
        }

        DB::transaction(function () use ($event, $reason, $notifyParticipants) {
            // Update event status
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

            // Send cancellation notifications if requested
            if ($notifyParticipants && $event->clients()->exists()) {
                $this->sendCancellationNotifications($event, $reason);
            }

            // Log the cancellation
            $event->logActivity('event_cancelled', [
                'reason' => $reason,
                'notify_participants' => $notifyParticipants,
            ]);
        });

        return true;
    }

    /**
     * Validate event modifications.
     */
    public function validateModification(Event $event, array $modifications): array
    {
        $errors = [];

        // Check if event date is being changed to past
        if (isset($modifications['event_date'])) {
            $newDate = Carbon::parse($modifications['event_date']);

            // Check if the new date is in the past (relative to today)
            if ($newDate->startOfDay()->isPast()) {
                $errors[] = 'Event date cannot be in the past';
            }

            // Only prevent changes to events happening within 24 hours (more flexible)
            // Also allow changes if the event has already passed
            // Note: We should only block if the CURRENT event date is within 24 hours
            $hoursUntilEvent = now()->diffInHours($event->event_date, false);
            if ($hoursUntilEvent > 0 && $hoursUntilEvent < 24) {
                $errors[] = 'Cannot reschedule events less than 24 hours away';
            }

            // Remove Tuesday restriction - allow events on any day
            // The business logic might prefer Tuesdays, but shouldn't prevent other days
            // if (!$newDate->isTuesday()) {
            //     $errors[] = 'Event date must be a Tuesday';
            // }
        }

        // Validate time format if provided
        if (isset($modifications['event_time'])) {
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9](:[0-5][0-9])?$/', $modifications['event_time'])) {
                $errors[] = 'Invalid time format';
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Reschedule email jobs for an event.
     */
    public function rescheduleEmailJobs(Event $event): void
    {
        $emailDates = $event->calculateEmailDates();

        // Map email types to their new scheduled dates
        $typeToDate = [
            'welcome' => $emailDates['welcome'],
            'reminder' => $emailDates['reminder'],
            'post_event' => $emailDates['post_event'],
            'follow_up' => $emailDates['follow_up'],
        ];

        foreach ($typeToDate as $type => $newDate) {
            $event->emailJobs()
                ->where('email_type', $type)
                ->where('status', 'pending')
                ->update(['scheduled_date' => $newDate]);
        }
    }

    /**
     * Record modification history.
     */
    private function recordModificationHistory(Event $event, array $originalValues, array $newValues): void
    {
        $history = $event->modification_history ?? [];

        $changes = [];
        foreach ($newValues as $key => $value) {
            if ($originalValues[$key] ?? null !== $value) {
                $changes[$key] = [
                    'from' => $originalValues[$key] ?? null,
                    'to' => $value,
                ];
            }
        }

        if (!empty($changes)) {
            $history[] = [
                'modified_at' => now()->toIso8601String(),
                'modified_by' => auth()->id() ?? null,
                'changes' => $changes,
            ];

            $event->update([
                'modification_history' => $history,
                'last_modified_at' => now(),
            ]);
        }
    }

    /**
     * Send modification notifications to participants.
     */
    private function sendModificationNotifications(Event $event, array $originalValues, array $modifications): void
    {
        // Determine the type of modification
        $template = $this->determineNotificationTemplate($originalValues, $modifications);

        foreach ($event->clients as $client) {
            EventNotificationJob::dispatch($event, $client, 'modification', [
                'template' => $template,
                'changes' => $modifications,
                'original' => $originalValues,
            ])->onQueue('emails');
        }
    }

    /**
     * Send cancellation notifications to participants.
     */
    private function sendCancellationNotifications(Event $event, string $reason): void
    {
        foreach ($event->clients as $client) {
            EventNotificationJob::dispatch($event, $client, 'cancellation', [
                'reason' => $reason,
            ])->onQueue('emails');
        }
    }

    /**
     * Determine the appropriate notification template based on changes.
     */
    private function determineNotificationTemplate(array $originalValues, array $modifications): string
    {
        if (isset($modifications['event_date'])) {
            return 'event_date_changed';
        }

        if (isset($modifications['event_time'])) {
            return 'event_time_changed';
        }

        if (isset($modifications['meeting_link']) || isset($modifications['description'])) {
            return 'event_details_changed';
        }

        return 'event_modified';
    }

    /**
     * Get modification history for an event.
     */
    public function getModificationHistory(Event $event): array
    {
        return $event->modification_history ?? [];
    }

    /**
     * Bulk modify recurring events.
     */
    public function bulkModifyRecurringEvents(Event $parentEvent, array $modifications): array
    {
        $results = [
            'modified' => 0,
            'failed' => 0,
        ];

        $eventsToModify = collect([$parentEvent])->merge($parentEvent->childEvents);

        foreach ($eventsToModify as $event) {
            if ($this->modifyEvent($event, $modifications, false)) {
                $results['modified']++;
            } else {
                $results['failed']++;
            }
        }

        // Send bulk notification if any events were modified
        if ($results['modified'] > 0) {
            $this->sendBulkModificationNotifications($parentEvent, $modifications);
        }

        return $results;
    }

    /**
     * Send bulk modification notifications.
     */
    private function sendBulkModificationNotifications(Event $parentEvent, array $modifications): void
    {
        $allEvents = collect([$parentEvent])->merge($parentEvent->childEvents);
        $allClients = $allEvents->flatMap->clients->unique('email');

        foreach ($allClients as $client) {
            EventNotificationJob::dispatch($parentEvent, $client, 'bulk_modification', [
                'modifications' => $modifications,
                'affected_events' => $allEvents->count(),
            ])->onQueue('emails');
        }
    }
}