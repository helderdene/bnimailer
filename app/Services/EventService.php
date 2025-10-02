<?php

namespace App\Services;

use App\Models\Client;
use App\Models\EmailJob;
use App\Models\Event;
use Illuminate\Support\Facades\DB;

class EventService
{
    /**
     * Create email jobs for a client when they register for an event.
     */
    public function scheduleClientEmails(Client $client): void
    {
        $event = $client->event;
        $emailDates = $event->calculateEmailDates();

        DB::transaction(function () use ($client, $event, $emailDates) {
            // Define email campaigns (only 4 initial emails)
            // Post-event email will be determined based on attendance status
            $campaigns = [
                [
                    'type' => 'welcome',
                    'date' => $emailDates['welcome'],
                    'subject' => "Welcome! You're registered for {$event->name}",
                ],
                [
                    'type' => 'reminder',
                    'date' => $emailDates['reminder'],
                    'subject' => "Reminder: {$event->name} is tomorrow",
                ],
                [
                    'type' => 'post_event',
                    'date' => $emailDates['post_event'],
                    'subject' => "Update from {$event->name}",
                ],
                [
                    'type' => 'follow_up',
                    'date' => $emailDates['follow_up'],
                    'subject' => "Follow-up from {$event->name}",
                ],
            ];

            foreach ($campaigns as $campaign) {
                EmailJob::create([
                    'event_id' => $event->id,
                    'client_id' => $client->id,
                    'email_type' => $campaign['type'],
                    'scheduled_date' => $campaign['date'],
                    'status' => 'pending',
                    'recipient_email' => $client->email,
                    'subject' => $campaign['subject'],
                ]);
            }

            // Log the enrollment
            $event->logActivity('client_email_jobs_created', [
                'client_id' => $client->id,
                'client_email' => $client->email,
                'jobs_count' => count($campaigns),
            ]);
        });
    }

    /**
     * Cancel all pending email jobs for an event.
     */
    public function cancelEventEmails(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $cancelled = $event->emailJobs()
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            $event->logActivity('email_jobs_cancelled', [
                'count' => $cancelled,
                'reason' => 'Event status changed',
            ]);
        });
    }

    /**
     * Process post-event emails based on attendance.
     */
    public function processPostEventEmails(Event $event): void
    {
        if (! $event->attendance_updated) {
            return;
        }

        DB::transaction(function () use ($event) {
            $clients = $event->clients()->with('emailJobs')->get();

            foreach ($clients as $client) {
                // Get post-event email job
                $postEventJob = $client->emailJobs()
                    ->where('email_type', 'post_event')
                    ->where('status', 'pending')
                    ->first();

                if ($postEventJob) {
                    // Update the post-event email type and subject based on attendance
                    if ($client->attendance_status === 'attended') {
                        $postEventJob->update([
                            'email_type' => 'success',
                            'subject' => "Thank you for attending {$event->name}",
                        ]);
                    } elseif ($client->attendance_status === 'did_not_attend') {
                        $postEventJob->update([
                            'email_type' => 'no_show',
                            'subject' => "We missed you at {$event->name}",
                        ]);
                    }
                }

                // Legacy: Handle old jobs with separate success/no_show types
                $legacyJobs = $client->emailJobs()
                    ->whereIn('email_type', ['success', 'no_show'])
                    ->where('status', 'pending')
                    ->get();

                foreach ($legacyJobs as $job) {
                    // Cancel the inappropriate email based on attendance
                    if ($client->attendance_status === 'attended' && $job->email_type === 'no_show') {
                        $job->cancel();
                    } elseif ($client->attendance_status === 'did_not_attend' && $job->email_type === 'success') {
                        $job->cancel();
                    }
                    // The appropriate email remains pending and will be sent
                }
            }

            $event->logActivity('post_event_emails_processed', [
                'clients_processed' => $clients->count(),
            ]);
        });
    }

    /**
     * Get email statistics for an event.
     */
    public function getEmailStatistics(Event $event): array
    {
        $stats = $event->emailJobs()
            ->select('email_type', 'status', DB::raw('count(*) as count'))
            ->groupBy('email_type', 'status')
            ->get();

        $result = [];
        foreach ($stats as $stat) {
            if (! isset($result[$stat->email_type])) {
                $result[$stat->email_type] = [
                    'pending' => 0,
                    'sent' => 0,
                    'failed' => 0,
                    'cancelled' => 0,
                ];
            }
            $result[$stat->email_type][$stat->status] = $stat->count;
        }

        return $result;
    }

    /**
     * Check if event has capacity for more participants.
     */
    public function hasCapacity(Event $event): bool
    {
        if (is_null($event->max_participants)) {
            return true;
        }

        return $event->registrationCount() < $event->max_participants;
    }

    /**
     * Get upcoming events with registration counts.
     */
    public function getUpcomingEvents(int $limit = 10)
    {
        return Event::upcoming()
            ->withCount('clients')
            ->with(['emailJobs' => function ($query) {
                $query->select('event_id', 'status', DB::raw('count(*) as count'))
                    ->groupBy('event_id', 'status');
            }])
            ->limit($limit)
            ->get();
    }

    /**
     * Clone an existing event to a new date.
     */
    public function cloneEvent(Event $event, string $newDate): Event
    {
        $newEvent = $event->replicate();
        $newEvent->event_date = $newDate;
        $newEvent->status = 'active';
        $newEvent->attendance_updated = false;
        $newEvent->attendance_updated_at = null;
        $newEvent->save();

        $newEvent->logActivity('cloned', [
            'source_event_id' => $event->id,
            'source_event_name' => $event->name,
        ]);

        return $newEvent;
    }
}
