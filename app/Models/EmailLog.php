<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class EmailLog extends Model
{
    use HasFactory, BelongsToUser;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'campaign_id',
        'client_id',
        'event_id',
        'email_type',
        'recipient_email',
        'subject',
        'status',
        'sent_at',
        'delivered_at',
        'opened_at',
        'clicked_at',
        'open_count',
        'click_count',
        'failed_at',
        'error_message',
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
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'opened_at' => 'datetime',
            'clicked_at' => 'datetime',
            'failed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Valid statuses.
     */
    const VALID_STATUSES = [
        'pending',
        'sent',
        'failed',
        'bounced',
        'cancelled',
    ];

    /**
     * Maximum retry attempts.
     */
    const MAX_RETRY_ATTEMPTS = 3;

    /**
     * Maximum age for retryable emails (in hours).
     */
    const MAX_RETRY_AGE_HOURS = 24;

    /**
     * Get the campaign that owns the email log.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class, 'campaign_id');
    }

    /**
     * Get the client that owns the email log.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the event that owns the email log.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Scope a query to only include pending emails.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include sent emails.
     */
    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', 'sent');
    }

    /**
     * Scope a query to only include failed emails.
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', 'failed');
    }

    /**
     * Scope a query to filter by email type.
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('email_type', $type);
    }

    /**
     * Scope a query to filter by date range.
     */
    public function scopeCreatedBetween(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * Mark the email as sent.
     */
    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => Carbon::now(),
            'error_message' => null,
        ]);
    }

    /**
     * Mark the email as failed.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'failed_at' => Carbon::now(),
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Mark the email as bounced.
     */
    public function markAsBounced(string $bounceReason): void
    {
        $this->update([
            'status' => 'bounced',
            'error_message' => $bounceReason,
        ]);
    }

    /**
     * Set metadata for the email log.
     */
    public function setMetadata(array $metadata): void
    {
        $this->update(['metadata' => $metadata]);
    }

    /**
     * Get metadata for the email log.
     */
    public function getMetadata(): array
    {
        return $this->metadata ?: [];
    }

    /**
     * Get a specific metadata value.
     */
    public function getMetadataValue(string $key, mixed $default = null): mixed
    {
        return data_get($this->metadata, $key, $default);
    }

    /**
     * Add or update a metadata value.
     */
    public function updateMetadata(string $key, mixed $value): void
    {
        $metadata = $this->metadata ?: [];
        data_set($metadata, $key, $value);
        $this->update(['metadata' => $metadata]);
    }

    /**
     * Calculate delivery time in seconds.
     */
    public function getDeliveryTime(): ?int
    {
        if (!$this->sent_at || !$this->created_at) {
            return null;
        }

        return $this->created_at->diffInSeconds($this->sent_at);
    }

    /**
     * Check if the email is retryable.
     */
    public function isRetryable(): bool
    {
        // Can't retry sent, bounced, or cancelled emails
        if (in_array($this->status, ['sent', 'bounced', 'cancelled'])) {
            return false;
        }

        // Check if the email is too old to retry
        if ($this->created_at->diffInHours(Carbon::now()) > self::MAX_RETRY_AGE_HOURS) {
            return false;
        }

        // Check retry count
        if ($this->hasExceededRetryLimit()) {
            return false;
        }

        return true;
    }

    /**
     * Get the retry count from metadata.
     */
    public function getRetryCount(): int
    {
        return $this->getMetadataValue('retry_count', 0);
    }

    /**
     * Increment the retry count.
     */
    public function incrementRetryCount(): void
    {
        $count = $this->getRetryCount();
        $this->updateMetadata('retry_count', $count + 1);
        $this->updateMetadata('last_retry_at', Carbon::now()->toIso8601String());
    }

    /**
     * Check if the email has exceeded the retry limit.
     */
    public function hasExceededRetryLimit(): bool
    {
        return $this->getRetryCount() >= self::MAX_RETRY_ATTEMPTS;
    }

    /**
     * Get a human-readable status label.
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'sent' => 'Sent',
            'failed' => 'Failed',
            'bounced' => 'Bounced',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get a human-readable email type label.
     */
    public function getTypeLabel(): string
    {
        return match ($this->email_type) {
            'reminder_5day' => '5-Day Reminder',
            'reminder_1day' => '1-Day Reminder',
            'attendance_thank_you' => 'Thank You',
            'attendance_missed' => 'We Missed You',
            'follow_up' => 'Follow-up',
            default => ucfirst(str_replace('_', ' ', $this->email_type)),
        };
    }
}