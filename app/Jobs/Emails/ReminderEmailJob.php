<?php

namespace App\Jobs\Emails;

use App\Models\EmailLog;
use App\Mail\ReminderEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Exception;

class ReminderEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The email log instance.
     */
    public EmailLog $emailLog;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The maximum number of unhandled exceptions to allow before failing.
     */
    public int $maxExceptions = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 120;

    /**
     * Create a new job instance.
     */
    public function __construct(EmailLog $emailLog)
    {
        $this->emailLog = $emailLog;
        $this->queue = 'emails';
    }

    /**
     * Calculate the number of seconds to wait before retrying the job.
     *
     * @return array<int>
     */
    public function backoff(): array
    {
        return [60, 300, 900]; // 1 minute, 5 minutes, 15 minutes
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Skip if email is already sent or cancelled
        if (in_array($this->emailLog->status, ['sent', 'cancelled'])) {
            Log::info("Skipping email {$this->emailLog->id} with status {$this->emailLog->status}");
            return;
        }

        try {
            // Load relationships
            $this->emailLog->load(['client', 'event', 'campaign']);

            $client = $this->emailLog->client;
            $event = $this->emailLog->event;

            if (!$client || !$event) {
                throw new Exception('Client or Event not found for email log');
            }

            // Check email preferences
            if ($this->shouldSkipBasedOnPreferences()) {
                $this->emailLog->update([
                    'status' => 'cancelled',
                    'error_message' => 'User opted out of reminder emails',
                ]);
                return;
            }

            // Determine the type of reminder
            $reminderType = $this->emailLog->email_type === 'reminder_5day' ? '5-day' : '1-day';

            // Create and send the mailable
            $mailable = new ReminderEmail(
                $client,
                $event,
                $reminderType
            );

            Mail::to($this->emailLog->recipient_email)
                ->send($mailable);

            // Mark as sent
            $this->emailLog->markAsSent();

            // Update metadata
            $this->emailLog->updateMetadata('sent_via', 'reminder_job');
            $this->emailLog->updateMetadata('reminder_type', $reminderType);

            // Update client's last email sent timestamp
            $client->update(['last_email_sent_at' => now()]);

            Log::info("Successfully sent {$reminderType} reminder email to {$this->emailLog->recipient_email}");

            // Check if campaign should be marked as completed
            $this->checkCampaignCompletion();

        } catch (Exception $e) {
            $this->handleFailure($e);
            throw $e; // Re-throw to trigger retry
        }
    }

    /**
     * Check if the campaign is complete and update status
     */
    protected function checkCampaignCompletion(): void
    {
        $campaign = $this->emailLog->campaign;

        if (!$campaign) {
            return;
        }

        // Check if all emails for this campaign are processed
        $pendingCount = $campaign->emailLogs()
            ->where('status', 'pending')
            ->count();

        if ($pendingCount === 0) {
            // All emails have been processed
            $campaign->markAsCompleted();
            Log::info("Campaign {$campaign->id} marked as completed - all emails processed");
        }
    }

    /**
     * Check if email should be skipped based on preferences.
     */
    protected function shouldSkipBasedOnPreferences(): bool
    {
        $preferences = $this->emailLog->client->email_preferences ?? [];

        // Check if reminder emails are disabled
        if (isset($preferences['reminder_emails']) && $preferences['reminder_emails'] === false) {
            return true;
        }

        // Check if all emails are disabled
        if (isset($preferences['all_emails']) && $preferences['all_emails'] === false) {
            return true;
        }

        return false;
    }

    /**
     * Handle job failure.
     */
    protected function handleFailure(Exception $exception): void
    {
        $this->emailLog->markAsFailed($exception->getMessage());
        $this->emailLog->incrementRetryCount();

        Log::error("Failed to send reminder email {$this->emailLog->id}: {$exception->getMessage()}");

        // If this is the last retry, update the campaign
        if ($this->attempts() >= $this->tries) {
            $this->updateCampaignOnFinalFailure();
        }
    }

    /**
     * Update campaign statistics on final failure.
     */
    protected function updateCampaignOnFinalFailure(): void
    {
        if ($campaign = $this->emailLog->campaign) {
            $stats = $campaign->getStatistics();

            // If all emails in the campaign have been processed
            if ($stats['pending'] === 0) {
                if ($stats['failed'] > 0) {
                    $campaign->markAsFailed("Some emails failed to send");
                } else {
                    $campaign->markAsCompleted();
                }
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("Reminder email job permanently failed for email {$this->emailLog->id}: {$exception->getMessage()}");

        // Ensure the email is marked as failed
        if ($this->emailLog->status !== 'failed') {
            $this->emailLog->markAsFailed("Job failed after {$this->tries} attempts: {$exception->getMessage()}");
        }
    }

    /**
     * Determine the time at which the job should timeout.
     */
    public function retryUntil(): \DateTime
    {
        return now()->addHours(24);
    }
}