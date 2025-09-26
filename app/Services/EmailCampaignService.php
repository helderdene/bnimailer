<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Client;
use App\Models\EmailCampaign;
use App\Models\EmailLog;
use App\Jobs\Emails\ReminderEmailJob;
use App\Jobs\Emails\AttendanceBasedEmailJob;
use App\Jobs\Emails\FollowUpEmailJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EmailCampaignService
{
    /**
     * Schedule all email campaigns for an event.
     */
    public function scheduleEventCampaigns(Event $event): void
    {
        if (!$event->email_campaign_enabled) {
            Log::info("Email campaigns disabled for event {$event->id}");
            return;
        }

        DB::transaction(function () use ($event) {
            // Calculate email dates
            $eventDate = Carbon::parse($event->event_date . ' ' . $event->event_time);

            // Create campaigns with proper scheduling
            $campaigns = [
                [
                    'type' => 'reminder_5day',
                    'scheduled_at' => $eventDate->copy()->subDays(5)->setTime(10, 0),
                ],
                [
                    'type' => 'reminder_1day',
                    'scheduled_at' => $eventDate->copy()->subDay()->setTime(10, 0),
                ],
                [
                    'type' => 'attendance_based',
                    'scheduled_at' => $eventDate->copy()->addHours(2), // 2 hours after event
                ],
                [
                    'type' => 'follow_up',
                    'scheduled_at' => $eventDate->copy()->addDay()->setTime(10, 0),
                ],
            ];

            foreach ($campaigns as $campaignData) {
                $campaign = EmailCampaign::create([
                    'event_id' => $event->id,
                    'campaign_type' => $campaignData['type'],
                    'status' => 'scheduled',
                    'scheduled_at' => $campaignData['scheduled_at'],
                ]);

                Log::info("Created {$campaignData['type']} campaign {$campaign->id} for event {$event->id}");
            }
        });
    }

    /**
     * Schedule email logs for a client registration.
     */
    public function scheduleClientEmails(Client $client): void
    {
        $event = $client->event;

        if (!$event || !$event->email_campaign_enabled) {
            return;
        }

        DB::transaction(function () use ($client, $event) {
            // Get or create campaigns for this event
            $campaigns = $this->getOrCreateEventCampaigns($event);

            foreach ($campaigns as $campaign) {
                // Determine email types based on campaign
                $emailTypes = $this->getEmailTypesForCampaign($campaign->campaign_type);

                foreach ($emailTypes as $emailType) {
                    // Skip if email already exists for this client and type
                    if ($this->emailExists($client, $emailType)) {
                        continue;
                    }

                    $emailLog = EmailLog::create([
                        'campaign_id' => $campaign->id,
                        'client_id' => $client->id,
                        'event_id' => $event->id,
                        'email_type' => $emailType,
                        'recipient_email' => $client->email,
                        'subject' => $this->generateEmailSubject($emailType, $event, $client),
                        'status' => 'pending',
                    ]);

                    // Schedule the job with appropriate delay
                    $this->scheduleEmailJob($emailLog, $campaign);
                }
            }

            Log::info("Scheduled emails for client {$client->id} for event {$event->id}");
        });
    }

    /**
     * Process due campaigns.
     */
    public function processDueCampaigns(): int
    {
        $dueCampaigns = EmailCampaign::due()->get();
        $processed = 0;

        foreach ($dueCampaigns as $campaign) {
            $this->processCampaign($campaign);
            $processed++;
        }

        return $processed;
    }

    /**
     * Process a single campaign.
     */
    public function processCampaign(EmailCampaign $campaign): void
    {
        // Mark campaign as processing
        $campaign->markAsProcessing();

        // Get all pending emails for this campaign
        $pendingEmails = $campaign->emailLogs()->pending()->get();

        Log::info("Processing campaign {$campaign->id} with {$pendingEmails->count()} pending emails");

        foreach ($pendingEmails as $emailLog) {
            $this->dispatchEmailJob($emailLog, $campaign);
        }

        // If no pending emails, mark as completed
        if ($pendingEmails->isEmpty()) {
            $campaign->markAsCompleted();
        }
    }

    /**
     * Dispatch the appropriate job for an email log.
     */
    protected function dispatchEmailJob(EmailLog $emailLog, EmailCampaign $campaign): void
    {
        $job = match ($campaign->campaign_type) {
            'reminder_5day', 'reminder_1day' => new ReminderEmailJob($emailLog),
            'attendance_based' => new AttendanceBasedEmailJob($emailLog),
            'follow_up' => new FollowUpEmailJob($emailLog),
            default => null,
        };

        if ($job) {
            dispatch($job);
            Log::info("Dispatched {$campaign->campaign_type} job for email {$emailLog->id}");
        }
    }

    /**
     * Schedule an email job with appropriate delay.
     */
    protected function scheduleEmailJob(EmailLog $emailLog, EmailCampaign $campaign): void
    {
        $delay = $campaign->scheduled_at->diffInSeconds(now(), false);

        if ($delay <= 0) {
            // Campaign is already due, dispatch immediately
            $this->dispatchEmailJob($emailLog, $campaign);
        } else {
            // Schedule for future
            $job = match ($campaign->campaign_type) {
                'reminder_5day', 'reminder_1day' => new ReminderEmailJob($emailLog),
                'attendance_based' => new AttendanceBasedEmailJob($emailLog),
                'follow_up' => new FollowUpEmailJob($emailLog),
                default => null,
            };

            if ($job) {
                dispatch($job)->delay($delay);
                Log::info("Scheduled {$campaign->campaign_type} job for email {$emailLog->id} with {$delay} seconds delay");
            }
        }
    }

    /**
     * Get or create campaigns for an event.
     */
    protected function getOrCreateEventCampaigns(Event $event): \Illuminate\Database\Eloquent\Collection
    {
        $existingCampaigns = $event->emailCampaigns;

        if ($existingCampaigns->isEmpty()) {
            $this->scheduleEventCampaigns($event);
            return $event->fresh()->emailCampaigns;
        }

        return $existingCampaigns;
    }

    /**
     * Get email types for a campaign type.
     */
    protected function getEmailTypesForCampaign(string $campaignType): array
    {
        return match ($campaignType) {
            'reminder_5day' => ['reminder_5day'],
            'reminder_1day' => ['reminder_1day'],
            'attendance_based' => ['attendance_thank_you', 'attendance_missed'],
            'follow_up' => ['follow_up'],
            default => [],
        };
    }

    /**
     * Check if an email already exists for a client and type.
     */
    protected function emailExists(Client $client, string $emailType): bool
    {
        return EmailLog::where('client_id', $client->id)
            ->where('email_type', $emailType)
            ->whereNotIn('status', ['cancelled'])
            ->exists();
    }

    /**
     * Generate email subject based on type.
     */
    protected function generateEmailSubject(string $emailType, Event $event, Client $client): string
    {
        return match ($emailType) {
            'reminder_5day' => "Reminder: {$event->name} in 5 Days",
            'reminder_1day' => "Tomorrow: {$event->name}",
            'attendance_thank_you' => "Thank you for attending {$event->name}",
            'attendance_missed' => "We missed you at {$event->name}",
            'follow_up' => "Follow-up from {$event->name}",
            default => "Update from {$event->name}",
        };
    }

    /**
     * Cancel all pending emails for an event.
     */
    public function cancelEventEmails(Event $event): void
    {
        DB::transaction(function () use ($event) {
            // Cancel all scheduled campaigns
            $event->emailCampaigns()
                ->where('status', 'scheduled')
                ->update(['status' => 'cancelled']);

            // Cancel all pending email logs
            EmailLog::where('event_id', $event->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'error_message' => 'Event cancelled',
                ]);

            Log::info("Cancelled all emails for event {$event->id}");
        });
    }

    /**
     * Retry failed emails for a campaign.
     */
    public function retryFailedEmails(EmailCampaign $campaign): int
    {
        $failedEmails = $campaign->emailLogs()
            ->failed()
            ->get()
            ->filter(fn($log) => $log->isRetryable());

        $retried = 0;
        foreach ($failedEmails as $emailLog) {
            $emailLog->update(['status' => 'pending']);
            $this->dispatchEmailJob($emailLog, $campaign);
            $retried++;
        }

        Log::info("Retried {$retried} failed emails for campaign {$campaign->id}");

        return $retried;
    }
}