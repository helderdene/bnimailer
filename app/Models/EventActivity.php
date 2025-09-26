<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventActivity extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'event_id',
        'user_id',
        'action',
        'data',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    /**
     * Get the event that the activity belongs to.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the user that performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get human-readable action description.
     */
    public function getDescriptionAttribute(): string
    {
        $descriptions = [
            'created' => 'Event created',
            'updated' => 'Event updated',
            'status_changed' => 'Status changed',
            'client_enrolled' => 'Client enrolled',
            'client_removed' => 'Client removed',
            'attendance_updated' => 'Attendance updated',
            'email_sent' => 'Email sent',
            'email_failed' => 'Email failed',
            'email_cancelled' => 'Email cancelled',
        ];

        $description = $descriptions[$this->action] ?? ucfirst(str_replace('_', ' ', $this->action));

        // Add additional context from data if available
        if ($this->action === 'status_changed' && isset($this->data['from'], $this->data['to'])) {
            $description .= " from {$this->data['from']} to {$this->data['to']}";
        } elseif ($this->action === 'client_enrolled' && isset($this->data['client_email'])) {
            $description .= ": {$this->data['client_email']}";
        } elseif ($this->action === 'email_sent' && isset($this->data['email_type'])) {
            $description .= ": {$this->data['email_type']}";
        }

        return $description;
    }

    /**
     * Get formatted created at date.
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->created_at->format('M j, Y g:i A');
    }

    /**
     * Scope for recent activities.
     */
    public function scopeRecent($query, int $limit = 10)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }

    /**
     * Scope for activities by action.
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope for activities by user.
     */
    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }
}
