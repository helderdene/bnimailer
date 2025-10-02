<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailJob extends Model
{
    use HasFactory, BelongsToUser;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'event_id',
        'client_id',
        'email_type',
        'scheduled_date',
        'status',
        'recipient_email',
        'subject',
        'sent_at',
        'error_message',
        'attempts',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'sent_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Valid email types.
     */
    const EMAIL_TYPES = ['welcome', 'reminder', 'success', 'no_show', 'follow_up'];

    /**
     * Valid status values.
     */
    const STATUSES = ['pending', 'sent', 'failed', 'cancelled'];

    /**
     * Get the event that the email job belongs to.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the client that the email job belongs to.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Check if email type is valid.
     */
    public function isValidEmailType(): bool
    {
        return in_array($this->email_type, self::EMAIL_TYPES);
    }

    /**
     * Check if status is valid.
     */
    public function isValidStatus(): bool
    {
        return in_array($this->status, self::STATUSES);
    }

    /**
     * Mark email as sent.
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        // Log the email sent
        $this->event->logActivity('email_sent', [
            'email_job_id' => $this->id,
            'email_type' => $this->email_type,
            'recipient' => $this->recipient_email,
        ]);
    }

    /**
     * Mark email as failed.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->increment('attempts');
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]);

        // Log the failure
        $this->event->logActivity('email_failed', [
            'email_job_id' => $this->id,
            'email_type' => $this->email_type,
            'error' => $errorMessage,
            'attempts' => $this->attempts,
        ]);
    }

    /**
     * Retry the email job.
     */
    public function retry(): void
    {
        $this->increment('attempts');
        $this->update([
            'status' => 'pending',
            'error_message' => null,
        ]);
    }

    /**
     * Cancel the email job.
     */
    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);

        // Log the cancellation
        $this->event->logActivity('email_cancelled', [
            'email_job_id' => $this->id,
            'email_type' => $this->email_type,
        ]);
    }

    /**
     * Update metadata for the email job.
     */
    public function updateMetadata(array $metadata): void
    {
        $currentMetadata = $this->metadata ?? [];
        $this->update([
            'metadata' => array_merge($currentMetadata, $metadata),
        ]);
    }

    /**
     * Check if email should wait for attendance update.
     */
    public function shouldWaitForAttendance(): bool
    {
        // Post-event emails (success/no_show) should wait for attendance update
        if (in_array($this->email_type, ['success', 'no_show'])) {
            return ! $this->event->attendance_updated;
        }

        return false;
    }

    /**
     * Check if email is ready to be sent.
     */
    public function isReadyToSend(): bool
    {
        // Check if status is pending
        if ($this->status !== 'pending') {
            return false;
        }

        // Check if scheduled date has passed
        if (Carbon::parse($this->scheduled_date)->isFuture()) {
            return false;
        }

        // Check if we need to wait for attendance
        if ($this->shouldWaitForAttendance()) {
            return false;
        }

        // Check max retry attempts (3 attempts max)
        if ($this->attempts >= 3) {
            return false;
        }

        return true;
    }

    /**
     * Scope for pending jobs.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for jobs due to be sent.
     */
    public function scopeDue($query)
    {
        return $query->where('status', 'pending')
            ->where('scheduled_date', '<=', now()->toDateString());
    }

    /**
     * Scope for sent jobs.
     */
    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope for failed jobs.
     */
    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope for jobs by email type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('email_type', $type);
    }

    /**
     * Get email template path based on type.
     */
    public function getTemplatePath(): string
    {
        return "emails.{$this->email_type}";
    }

    /**
     * Get email data for template.
     */
    public function getTemplateData(): array
    {
        return [
            'client' => $this->client,
            'event' => $this->event,
            'meeting_link' => $this->event->meeting_link,
            'event_date' => $this->event->getFormattedDateTimeAttribute,
        ];
    }

    /**
     * Get human-readable status.
     */
    public function getStatusLabelAttribute(): string
    {
        $labels = [
            'pending' => 'Pending',
            'sent' => 'Sent',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
        ];

        return $labels[$this->status] ?? 'Unknown';
    }

    /**
     * Get human-readable email type.
     */
    public function getEmailTypeLabelAttribute(): string
    {
        $labels = [
            'welcome' => 'Welcome Email',
            'reminder' => 'Reminder Email',
            'success' => 'Success Email',
            'no_show' => 'No-Show Email',
            'follow_up' => 'Follow-up Email',
        ];

        return $labels[$this->email_type] ?? 'Unknown';
    }
}
