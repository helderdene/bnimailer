<?php

namespace App\Jobs\Emails;

use App\Models\EmailLog;
use App\Mail\AttendanceThankYouEmail;
use App\Mail\AttendanceMissedEmail;
use App\Exceptions\AttendanceNotRecordedException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Exception;

class AttendanceBasedEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The email log instance.
     */
    public EmailLog $emailLog;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 5;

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
        return [300, 900, 1800, 3600, 7200]; // 5min, 15min, 30min, 1hr, 2hr
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Skip if email is already sent or cancelled
        if (in_array($this->emailLog->status, ['sent', 'cancelled'])) {
            Log::info("Skipping attendance email {$this->emailLog->id} with status {$this->emailLog->status}");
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

            // Check if attendance has been recorded
            if (!$event->attendance_updated) {
                Log::warning("Attendance not yet recorded for event {$event->id}, requeueing email {$this->emailLog->id}");

                // Don't mark as failed, throw exception to retry later
                throw new AttendanceNotRecordedException("Attendance not recorded for event {$event->id}");
            }

            // Check email preferences
            if ($this->shouldSkipBasedOnPreferences()) {
                $this->emailLog->update([
                    'status' => 'cancelled',
                    'error_message' => 'User opted out of attendance emails',
                ]);
                return;
            }

            // For attendance_based emails, determine the appropriate email based on attendance status
            if ($this->emailLog->email_type === 'attendance_based') {
                // This is fine - we'll send the appropriate email based on attendance status
            } else {
                // Verify attendance status matches email type for specific types
                if (!$this->isCorrectEmailTypeForAttendance()) {
                    $this->emailLog->update([
                        'status' => 'cancelled',
                        'error_message' => 'Email type does not match attendance status',
                    ]);
                    Log::info("Cancelled email {$this->emailLog->id}: type mismatch with attendance");
                    return;
                }
            }

            // Send appropriate email based on type
            $this->sendAttendanceEmail();

            // Mark as sent
            $this->emailLog->markAsSent();

            // Update metadata
            $this->emailLog->updateMetadata('sent_via', 'attendance_job');
            $this->emailLog->updateMetadata('attendance_status', $client->attendance_status);

            // Update client's last email sent timestamp
            $client->update(['last_email_sent_at' => now()]);

            Log::info("Successfully sent attendance email to {$this->emailLog->recipient_email}");

            // Check if campaign should be marked as completed
            $this->checkCampaignCompletion();

        } catch (AttendanceNotRecordedException $e) {
            // Don't mark as failed, just release back to queue
            if (method_exists($this, 'release')) {
                $this->release($this->backoff()[$this->attempts() - 1] ?? 7200);
            } else {
                // For testing, just throw the exception
                throw $e;
            }

        } catch (Exception $e) {
            $this->handleFailure($e);
            throw $e; // Re-throw to trigger retry
        }
    }

    /**
     * Check if the email type matches the client's attendance status.
     */
    protected function isCorrectEmailTypeForAttendance(): bool
    {
        $client = $this->emailLog->client;
        $emailType = $this->emailLog->email_type;

        if ($emailType === 'attendance_thank_you' && $client->attendance_status === 'attended') {
            return true;
        }

        if ($emailType === 'attendance_missed' && $client->attendance_status === 'did_not_attend') {
            return true;
        }

        return false;
    }

    /**
     * Send the appropriate attendance email.
     */
    protected function sendAttendanceEmail(): void
    {
        $client = $this->emailLog->client;
        $event = $this->emailLog->event;

        // Determine which email to send based on email type or attendance status
        if ($this->emailLog->email_type === 'attendance_thank_you' ||
            ($this->emailLog->email_type === 'attendance_based' && $client->attendance_status === 'attended')) {
            $mailable = new AttendanceThankYouEmail($client, $event);
        } else {
            $mailable = new AttendanceMissedEmail($client, $event);
        }

        Mail::to($this->emailLog->recipient_email)->send($mailable);
    }

    /**
     * Check if email should be skipped based on preferences.
     */
    protected function shouldSkipBasedOnPreferences(): bool
    {
        $preferences = $this->emailLog->client->email_preferences ?? [];

        // Check if attendance emails are disabled
        if (isset($preferences['attendance_emails']) && $preferences['attendance_emails'] === false) {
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

        Log::error("Failed to send attendance email {$this->emailLog->id}: {$exception->getMessage()}");
    }

    /**
     * Handle a job failure.
     */
    public function failed(Exception $exception): void
    {
        Log::error("Attendance email job permanently failed for email {$this->emailLog->id}: {$exception->getMessage()}");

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
        // Give up to 48 hours for attendance to be recorded
        return now()->addHours(48);
    }
}