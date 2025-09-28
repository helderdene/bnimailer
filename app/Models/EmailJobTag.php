<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailJobTag extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_job_tags';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'job_id',
        'event_id',
        'campaign_type',
        'priority',
        'tagged_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'tagged_at' => 'datetime',
    ];

    /**
     * Get the event associated with this job tag.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Scope a query to filter by campaign type.
     */
    public function scopeByCampaignType($query, $type)
    {
        return $query->where('campaign_type', $type);
    }

    /**
     * Scope a query to filter by priority.
     */
    public function scopeByPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope a query to filter by event.
     */
    public function scopeForEvent($query, $eventId)
    {
        return $query->where('event_id', $eventId);
    }

    /**
     * Get Horizon tags for this job.
     */
    public function getHorizonTags(): array
    {
        $tags = [];

        if ($this->event_id) {
            $tags[] = "event:{$this->event_id}";
        }

        $tags[] = "campaign:{$this->campaign_type}";
        $tags[] = "priority:{$this->priority}";

        return $tags;
    }

    /**
     * Create a tag for a job.
     */
    public static function tagJob($jobId, $eventId, $campaignType, $priority = 'normal')
    {
        return static::create([
            'job_id' => $jobId,
            'event_id' => $eventId,
            'campaign_type' => $campaignType,
            'priority' => $priority,
            'tagged_at' => now(),
        ]);
    }
}