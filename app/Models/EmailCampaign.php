<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class EmailCampaign extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'event_id',
        'campaign_type',
        'status',
        'scheduled_at',
        'processed_at',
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
            'scheduled_at' => 'datetime',
            'processed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /**
     * Valid campaign types.
     */
    const VALID_TYPES = [
        'reminder_5day',
        'reminder_1day',
        'attendance_based',
        'follow_up',
    ];

    /**
     * Valid statuses.
     */
    const VALID_STATUSES = [
        'scheduled',
        'processing',
        'completed',
        'failed',
        'cancelled',
    ];

    /**
     * Get the event that owns the campaign.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the email logs for the campaign.
     */
    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class, 'campaign_id');
    }

    /**
     * Scope a query to only include scheduled campaigns.
     */
    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope a query to only include due campaigns.
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_at', '<=', Carbon::now());
    }

    /**
     * Scope a query to filter by campaign type.
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('campaign_type', $type);
    }

    /**
     * Mark the campaign as processing.
     */
    public function markAsProcessing(): void
    {
        $this->update([
            'status' => 'processing',
            'processed_at' => Carbon::now(),
        ]);
    }

    /**
     * Mark the campaign as completed.
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'processed_at' => $this->processed_at ?: Carbon::now(),
        ]);
    }

    /**
     * Mark the campaign as failed.
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]);
    }

    /**
     * Cancel the campaign and all pending emails.
     */
    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);

        $this->emailLogs()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);
    }

    /**
     * Check if the campaign is processable.
     */
    public function isProcessable(): bool
    {
        return $this->status === 'scheduled'
            && $this->scheduled_at->isPast();
    }

    /**
     * Check if the campaign type is valid.
     */
    public function isValidType(): bool
    {
        return in_array($this->campaign_type, self::VALID_TYPES);
    }

    /**
     * Get statistics for the campaign.
     */
    public function getStatistics(): array
    {
        $logs = $this->emailLogs;
        $total = $logs->count();
        $sent = $logs->where('status', 'sent')->count();
        $failed = $logs->where('status', 'failed')->count();
        $pending = $logs->where('status', 'pending')->count();
        $bounced = $logs->where('status', 'bounced')->count();
        $cancelled = $logs->where('status', 'cancelled')->count();

        return [
            'total' => $total,
            'sent' => $sent,
            'failed' => $failed,
            'pending' => $pending,
            'bounced' => $bounced,
            'cancelled' => $cancelled,
            'success_rate' => $total > 0 ? round(($sent / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * Get a human-readable name for the campaign type.
     */
    public function getTypeLabel(): string
    {
        return match ($this->campaign_type) {
            'reminder_5day' => '5-Day Reminder',
            'reminder_1day' => '1-Day Reminder',
            'attendance_based' => 'Attendance Based',
            'follow_up' => 'Follow-up',
            default => ucfirst(str_replace('_', ' ', $this->campaign_type)),
        };
    }
}