<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HorizonConfiguration extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'horizon_configuration';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'config_key',
        'config_value',
        'description',
        'updated_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'config_value' => 'array',
    ];

    /**
     * Get the user who last updated this configuration.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get a configuration value by key.
     */
    public static function getValue($key, $default = null)
    {
        $config = static::where('config_key', $key)->first();

        if (!$config) {
            return $default;
        }

        // Since config_value is cast as array, we need to handle single values
        $value = $config->config_value;

        if (is_array($value) && count($value) === 1 && isset($value[0])) {
            return $value[0];
        }

        return $value;
    }

    /**
     * Set a configuration value by key.
     */
    public static function setValue($key, $value, $description = null, $userId = null)
    {
        return static::updateOrCreate(
            ['config_key' => $key],
            [
                'config_value' => is_array($value) ? $value : [$value],
                'description' => $description,
                'updated_by' => $userId,
            ]
        );
    }

    /**
     * Get all configuration as an associative array.
     */
    public static function getAllConfig(): array
    {
        return static::all()->pluck('config_value', 'config_key')->map(function ($value) {
            if (is_array($value) && count($value) === 1 && isset($value[0])) {
                return $value[0];
            }
            return $value;
        })->toArray();
    }

    /**
     * Apply configuration to Horizon.
     */
    public static function applyToHorizon(): void
    {
        $configs = static::getAllConfig();

        // Update Horizon configuration dynamically
        foreach ($configs as $key => $value) {
            $configPath = "horizon.defaults.supervisor-1.{$key}";
            if (config()->has($configPath)) {
                config([$configPath => $value]);
            }
        }
    }
}