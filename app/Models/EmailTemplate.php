<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EmailTemplate extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'slug',
        'type',
        'subject',
        'body',
        'variables',
        'is_active',
        'is_default',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    /**
     * Template types.
     */
    public const TYPES = [
        'reminder_5_days' => 'Welcome Email (5 days before)',
        'reminder_1_day' => 'Reminder (1 day before)',
        'follow_up_attended' => 'Follow-up (Attended)',
        'follow_up_not_attended' => 'Follow-up (Not Attended)',
        'follow_up_1_day' => 'Follow-up (1 day after)',
        'event_cancelled' => 'Event Cancelled',
        'event_modified' => 'Event Modified',
    ];

    /**
     * Get the user who created the template.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Generate a unique slug for the template.
     */
    public static function generateUniqueSlug(string $name): string
    {
        $slug = Str::slug($name);
        $count = static::where('slug', 'like', $slug . '%')->count();

        return $count ? "{$slug}-{$count}" : $slug;
    }

    /**
     * Scope for active templates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for templates by type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Get the display name for the template type.
     */
    public function getTypeNameAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /**
     * Extract variables from template content.
     */
    public static function extractVariables(string $content): array
    {
        preg_match_all('/\{\{([^}]+)\}\}/', $content, $matches);
        return array_unique(array_map('trim', $matches[1]));
    }

    /**
     * Get all variables used in the template.
     */
    public function getUsedVariablesAttribute(): array
    {
        $subjectVars = self::extractVariables($this->subject);
        $bodyVars = self::extractVariables($this->body);

        return array_unique(array_merge($subjectVars, $bodyVars));
    }

    /**
     * Check if template has all required variables defined.
     */
    public function hasAllRequiredVariables(): bool
    {
        $used = $this->used_variables;
        $defined = $this->variables ?? [];

        return empty(array_diff($used, $defined));
    }

    /**
     * Clone this template with a new name.
     */
    public function cloneWithName(string $newName): self
    {
        $clone = $this->replicate();
        $clone->name = $newName;
        $clone->slug = self::generateUniqueSlug($newName);
        $clone->is_default = false;
        $clone->save();

        return $clone;
    }
}