<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes, BelongsToUser;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'event_id',
        'registration_date',
        'attendance_status',
        'notes',
        'email_preferences',
        'last_email_sent_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registration_date' => 'datetime',
            'email_preferences' => 'array',
            'last_email_sent_at' => 'datetime',
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function ($client) {
            if (is_null($client->registration_date)) {
                $client->registration_date = now();
            }
        });
    }

    /**
     * Get the event that the client belongs to.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the email jobs for the client.
     */
    public function emailJobs(): HasMany
    {
        return $this->hasMany(EmailJob::class);
    }

    /**
     * Get the email logs for the client.
     */
    public function emailLogs(): HasMany
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Check if email is duplicate within the event.
     */
    public function isDuplicateEmail(): bool
    {
        return static::where('event_id', $this->event_id)
            ->where('email', $this->email)
            ->where('id', '!=', $this->id ?? 0)
            ->exists();
    }

    /**
     * Mark client as attended.
     */
    public function markAsAttended(): void
    {
        $this->update(['attendance_status' => 'attended']);
    }

    /**
     * Mark client as did not attend.
     */
    public function markAsDidNotAttend(): void
    {
        $this->update(['attendance_status' => 'did_not_attend']);
    }

    /**
     * Create email campaign for the client.
     */
    public function createEmailCampaign(): void
    {
        $event = $this->event;
        $emailDates = $event->calculateEmailDates();

        // Define email types and their scheduled dates
        // Note: 'success' email will be changed to 'no_show' if participant doesn't attend
        $emailTypes = [
            'welcome' => $emailDates['welcome'],
            'reminder' => $emailDates['reminder'],
            'success' => $emailDates['post_event'], // Will be changed to 'no_show' if needed
            'follow_up' => $emailDates['follow_up'],
        ];

        foreach ($emailTypes as $type => $scheduledDate) {
            $this->emailJobs()->create([
                'event_id' => $event->id,
                'email_type' => $type,
                'scheduled_date' => $scheduledDate,
                'status' => 'pending',
                'recipient_email' => $this->email,
                'subject' => $this->generateEmailSubject($type, $event),
            ]);
        }

        // Log the enrollment
        $event->logActivity('client_enrolled', [
            'client_id' => $this->id,
            'client_email' => $this->email,
            'emails_scheduled' => array_keys($emailTypes),
        ]);
    }

    /**
     * Generate email subject based on type.
     */
    protected function generateEmailSubject(string $type, Event $event): string
    {
        $subjects = [
            'welcome' => "Welcome! You're registered for {$event->name}",
            'reminder' => "Reminder: {$event->name} is tomorrow",
            'post_event' => "Post-event update from {$event->name}", // Generic subject, will be updated based on attendance
            'success' => "Thank you for attending {$event->name}",
            'no_show' => "We missed you at {$event->name}",
            'follow_up' => "Follow-up from {$event->name}",
        ];

        return $subjects[$type] ?? "Update from {$event->name}";
    }

    /**
     * Scope to search by email.
     */
    public function scopeSearchByEmail($query, string $search)
    {
        return $query->where('email', 'like', "%{$search}%");
    }

    /**
     * Scope to filter by attendance status.
     */
    public function scopeAttendanceStatus($query, string $status)
    {
        return $query->where('attendance_status', $status);
    }

    /**
     * Scope for pending attendance.
     */
    public function scopePendingAttendance($query)
    {
        return $query->where('attendance_status', 'pending');
    }

    /**
     * Scope for attended clients.
     */
    public function scopeAttended($query)
    {
        return $query->where('attendance_status', 'attended');
    }

    /**
     * Scope for clients who did not attend.
     */
    public function scopeDidNotAttend($query)
    {
        return $query->where('attendance_status', 'did_not_attend');
    }

    /**
     * Get pending email jobs for the client.
     */
    public function getPendingEmailJobs()
    {
        return $this->emailJobs()->where('status', 'pending')->get();
    }

    /**
     * Cancel all pending email jobs.
     */
    public function cancelPendingEmails(): void
    {
        $this->emailJobs()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);
    }

    /**
     * Get formatted registration date.
     */
    public function getFormattedRegistrationDateAttribute(): string
    {
        return $this->registration_date->format('F j, Y g:i A');
    }

    /**
     * Get initials for avatar display.
     */
    public function getInitialsAttribute(): string
    {
        $names = explode(' ', $this->name);
        $initials = '';

        foreach ($names as $name) {
            $initials .= strtoupper(substr($name, 0, 1));
        }

        return substr($initials, 0, 2);
    }
}
