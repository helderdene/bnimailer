<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HorizonAlertRule extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'horizon_alert_rules';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'rule_name',
        'rule_type',
        'queue_name',
        'job_class',
        'threshold_value',
        'comparison_operator',
        'time_window_minutes',
        'enabled',
        'alert_email',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'threshold_value' => 'decimal:2',
        'enabled' => 'boolean',
        'time_window_minutes' => 'integer',
    ];

    /**
     * Get the alert history for this rule.
     */
    public function alertHistory(): HasMany
    {
        return $this->hasMany(HorizonAlertHistory::class, 'alert_rule_id');
    }

    /**
     * Scope a query to only include enabled rules.
     */
    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }

    /**
     * Scope a query to only include rules of a specific type.
     */
    public function scopeOfType($query, $type)
    {
        return $query->where('rule_type', $type);
    }

    /**
     * Check if the threshold is exceeded based on the comparison operator.
     */
    public function isThresholdExceeded($value): bool
    {
        return match ($this->comparison_operator) {
            '>' => $value > $this->threshold_value,
            '<' => $value < $this->threshold_value,
            '>=' => $value >= $this->threshold_value,
            '<=' => $value <= $this->threshold_value,
            '=' => $value == $this->threshold_value,
            default => false,
        };
    }
}