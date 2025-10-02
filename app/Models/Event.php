<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory, BelongsToUser;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'event_date',
        'event_time',
        'timezone',
        'meeting_link',
        'description',
        'status',
        'attendance_updated',
        'attendance_updated_at',
        'max_participants',
        'email_campaign_enabled',
        'attendance_recorded_at',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_end_date',
        'parent_event_id',
        'is_cancelled',
        'cancellation_reason',
        'cancelled_at',
        'modification_history',
        'last_modified_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'attendance_updated' => 'boolean',
            'attendance_updated_at' => 'datetime',
            'email_campaign_enabled' => 'boolean',
            'attendance_recorded_at' => 'datetime',
            'recurrence_end_date' => 'date',
            'is_cancelled' => 'boolean',
            'cancelled_at' => 'datetime',
            'modification_history' => 'array',
            'last_modified_at' => 'datetime',
        ];
    }

    /**
     * Get the clients for the event.
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    /**
     * Get the email jobs for the event.
     */
    public function emailJobs(): HasMany
    {
        return $this->hasMany(EmailJob::class);
    }

    /**
     * Get the activity logs for the event.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(EventActivity::class);
    }

    /**
     * Get the email campaigns for the event.
     */
    public function emailCampaigns(): HasMany
    {
        return $this->hasMany(EmailCampaign::class);
    }

    /**
     * Get the email logs for the event.
     */
    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Get the parent event (for recurring child events).
     */
    public function parentEvent(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'parent_event_id');
    }

    /**
     * Get the child events (for recurring parent events).
     */
    public function childEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'parent_event_id');
    }

    /**
     * Check if this is a recurring event.
     */
    public function isRecurring(): bool
    {
        return $this->recurrence_pattern !== 'none' && $this->recurrence_pattern !== null;
    }

    /**
     * Check if this is a parent event.
     */
    public function isParentEvent(): bool
    {
        return $this->isRecurring() && $this->parent_event_id === null;
    }

    /**
     * Check if this is a child event.
     */
    public function isChildEvent(): bool
    {
        return $this->parent_event_id !== null;
    }

    /**
     * Check if the event date is a Tuesday.
     */
    public function isValidTuesday(): bool
    {
        return Carbon::parse($this->event_date)->isTuesday();
    }

    /**
     * Check if the event date is in the future.
     */
    public function isDateInFuture(): bool
    {
        return Carbon::parse($this->event_date)->isFuture();
    }

    /**
     * Calculate email schedule dates based on event date.
     */
    public function calculateEmailDates(): array
    {
        $eventDate = Carbon::parse($this->event_date);

        return [
            'welcome' => $eventDate->copy()->subDays(5)->format('Y-m-d'),
            'reminder' => $eventDate->copy()->subDay()->format('Y-m-d'),
            'post_event' => $eventDate->format('Y-m-d'),
            'follow_up' => $eventDate->copy()->addDay()->format('Y-m-d'),
        ];
    }

    /**
     * Update event status with cascading effects.
     */
    public function updateStatus(string $status): void
    {
        $this->update(['status' => $status]);

        // Cancel pending email jobs if event is cancelled
        if ($status === 'cancelled') {
            $this->emailJobs()
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);
        }

        // Log the status change
        $this->logActivity('status_changed', [
            'from' => $this->getOriginal('status'),
            'to' => $status,
        ]);
    }

    /**
     * Get the registration count for the event.
     */
    public function registrationCount(): int
    {
        return $this->clients()->count();
    }

    /**
     * Update attendance for clients.
     */
    public function updateAttendance(array $attendance): void
    {
        // Update clients who attended
        if (! empty($attendance['attended'])) {
            $this->clients()
                ->whereIn('id', $attendance['attended'])
                ->update(['attendance_status' => 'attended']);
        }

        // Update clients who did not attend
        if (! empty($attendance['did_not_attend'])) {
            $this->clients()
                ->whereIn('id', $attendance['did_not_attend'])
                ->update(['attendance_status' => 'did_not_attend']);
        }

        // Mark attendance as updated
        $this->update([
            'attendance_updated' => true,
            'attendance_updated_at' => now(),
        ]);

        // Trigger post-event emails
        $this->triggerPostEventEmails();
    }

    /**
     * Trigger appropriate post-event emails based on attendance.
     */
    protected function triggerPostEventEmails(): void
    {
        // Get clients with their email jobs
        $clients = $this->clients()->with('emailJobs')->get();

        foreach ($clients as $client) {
            // Find post-event email jobs for this client
            $postEventJobs = $client->emailJobs()
                ->whereIn('email_type', ['success', 'no_show'])
                ->where('status', 'pending')
                ->get();

            foreach ($postEventJobs as $job) {
                // Cancel the inappropriate email type based on attendance
                if ($client->attendance_status === 'attended' && $job->email_type === 'no_show') {
                    $job->cancel();
                } elseif ($client->attendance_status === 'did_not_attend' && $job->email_type === 'success') {
                    $job->cancel();
                }
                // The appropriate email will be sent by the queue worker
            }
        }
    }

    /**
     * Log activity for the event.
     */
    public function logActivity(string $action, array $data = []): void
    {
        $this->activities()->create([
            'action' => $action,
            'data' => $data,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Check if event has reached maximum participants.
     */
    public function isFull(): bool
    {
        if (is_null($this->max_participants)) {
            return false;
        }

        return $this->registrationCount() >= $this->max_participants;
    }

    /**
     * Get formatted event datetime with timezone.
     */
    public function getFormattedDateTimeAttribute(): string
    {
        $date = Carbon::parse($this->event_date->format('Y-m-d').' '.$this->event_time);

        return $date->format('F j, Y g:i A').' '.$this->timezone;
    }

    /**
     * Scope for active events.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for upcoming events.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('event_date', '>=', now()->toDateString())
            ->orderBy('event_date');
    }

    /**
     * Scope for past events.
     */
    public function scopePast($query)
    {
        return $query->where('event_date', '<', now()->toDateString())
            ->orderBy('event_date', 'desc');
    }

    /**
     * Scope for non-cancelled events.
     */
    public function scopeNotCancelled($query)
    {
        return $query->where('is_cancelled', false);
    }

    /**
     * Scope for cancelled events.
     */
    public function scopeCancelled($query)
    {
        return $query->where('is_cancelled', true);
    }
}
