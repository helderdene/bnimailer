<?php

namespace App\Jobs\Emails;

use App\Models\EmailLog;
use App\Models\Event;
use App\Mail\FollowUpEmail;
use App\Mail\TemplatedEmail;
use App\Models\EmailTemplateDefault;
use App\Services\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

class FollowUpEmailJob implements ShouldQueue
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
     * Get the middleware the job should pass through.
     */
    public function middleware(): array
    {
        return [];
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return [
            'email',
            'follow_up',
            $this->emailLog->email_type ?? 'unknown',
            $this->emailLog->client_id ? "client:{$this->emailLog->client_id}" : null,
            $this->emailLog->event_id ? "event:{$this->emailLog->event_id}" : null,
        ];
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
        // Refresh the email log model without user scope since we're in a queue context
        $this->emailLog = EmailLog::withAllUsers()->find($this->emailLog->id);

        if (!$this->emailLog) {
            Log::error("Email log not found for ID: {$this->emailLog->id}");
            return;
        }

        // Skip if email is already sent or cancelled
        if (in_array($this->emailLog->status, ['sent', 'cancelled'])) {
            Log::info("Skipping follow-up email {$this->emailLog->id} with status {$this->emailLog->status}");
            return;
        }

        try {
            // Load relationships (also need to bypass user scope for related models)
            $this->emailLog->load([
                'client' => function ($query) {
                    $query->withAllUsers();
                },
                'event' => function ($query) {
                    $query->withAllUsers();
                },
                'campaign'
            ]);

            $client = $this->emailLog->client;
            $event = $this->emailLog->event;

            if (!$client || !$event) {
                throw new Exception('Client or Event not found for email log');
            }

            // Check email preferences
            if ($this->shouldSkipBasedOnPreferences()) {
                $this->emailLog->update([
                    'status' => 'cancelled',
                    'error_message' => 'User opted out of follow-up emails',
                ]);
                return;
            }

            // Get next upcoming event
            $nextEvent = $this->getNextUpcomingEvent();

            // Generate tracking ID for engagement metrics
            $trackingId = $this->generateTrackingId();

            // Get the user who owns the event
            $user = $event->user;

            if ($user) {
                // Use template service to get user-specific or default template
                $templateService = new EmailTemplateService();
                $template = $templateService->getTemplateForUser(EmailTemplateDefault::TYPE_FOLLOW_UP, $user);

                if ($template) {
                    // Render template with variables
                    $rendered = $templateService->renderTemplate($template, $event, $client);

                    // Send using templated email
                    Mail::to($this->emailLog->recipient_email)
                        ->send(new TemplatedEmail(
                            $rendered['subject'],
                            $rendered['body']
                        ));
                } else {
                    // Fallback to original mailable if no template found
                    $mailable = new FollowUpEmail(
                        $client,
                        $event,
                        $nextEvent,
                        $trackingId
                    );

                    Mail::to($this->emailLog->recipient_email)->send($mailable);
                }
            } else {
                // No user context, use original mailable
                $mailable = new FollowUpEmail(
                    $client,
                    $event,
                    $nextEvent,
                    $trackingId
                );

                Mail::to($this->emailLog->recipient_email)->send($mailable);
            }

            // Mark as sent
            $this->emailLog->markAsSent();

            // Update metadata with tracking information
            $this->updateTrackingMetadata($trackingId);

            // Update client's last email sent timestamp
            $client->update(['last_email_sent_at' => now()]);

            Log::info("Successfully sent follow-up email to {$this->emailLog->recipient_email}");

            // Check if campaign should be marked as completed
            $this->checkCampaignCompletion();

        } catch (Exception $e) {
            $this->handleFailure($e);
            throw $e; // Re-throw to trigger retry
        }
    }

    /**
     * Get the next upcoming event.
     */
    protected function getNextUpcomingEvent(): ?Event
    {
        return Event::active()
            ->upcoming()
            ->where('event_date', '>', now())
            ->first();
    }

    /**
     * Generate a unique tracking ID for engagement metrics.
     */
    protected function generateTrackingId(): string
    {
        return 'follow_up_' . Str::random(16) . '_' . $this->emailLog->id;
    }

    /**
     * Update metadata with tracking information.
     */
    protected function updateTrackingMetadata(string $trackingId): void
    {
        $this->emailLog->updateMetadata('tracking_id', $trackingId);
        $this->emailLog->updateMetadata('sent_timestamp', now()->timestamp);
        $this->emailLog->updateMetadata('sent_via', 'follow_up_job');
        $this->emailLog->updateMetadata('email_type', 'follow_up');
    }

    /**
     * Check if email should be skipped based on preferences.
     */
    protected function shouldSkipBasedOnPreferences(): bool
    {
        $preferences = $this->emailLog->client->email_preferences ?? [];

        // Check if follow-up emails are disabled
        if (isset($preferences['follow_up_emails']) && $preferences['follow_up_emails'] === false) {
            return true;
        }

        // Check if all emails are disabled
        if (isset($preferences['all_emails']) && $preferences['all_emails'] === false) {
            return true;
        }

        return false;
    }

    /**
     * Check if the campaign should be marked as completed.
     */
    protected function checkCampaignCompletion(): void
    {
        if ($campaign = $this->emailLog->campaign) {
            $stats = $campaign->getStatistics();

            // If all emails have been processed
            if ($stats['pending'] === 0) {
                if ($stats['failed'] > 0) {
                    Log::warning("Campaign {$campaign->id} completed with {$stats['failed']} failures");
                } else {
                    $campaign->markAsCompleted();
                    Log::info("Campaign {$campaign->id} completed successfully");
                }
            }
        }
    }

    /**
     * Handle job failure.
     */
    protected function handleFailure(Exception $exception): void
    {
        $this->emailLog->markAsFailed($exception->getMessage());
        $this->emailLog->incrementRetryCount();

        Log::error("Failed to send follow-up email {$this->emailLog->id}: {$exception->getMessage()}");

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
        Log::error("Follow-up email job permanently failed for email {$this->emailLog->id}: {$exception->getMessage()}");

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