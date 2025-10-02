<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EmailTemplate extends Model
{
    use HasFactory, BelongsToUser;

    /**
     * Email template types
     */
    const TYPES = [
        'reminder_5_days' => '5 Days Before Event',
        'reminder_1_day' => '1 Day Before Event',
        'attendance_yes' => 'Attended Event',
        'attendance_no' => 'Did Not Attend',
        'follow_up' => 'Follow-up (1 Day After)',
    ];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'default_template_id',
        'name',
        'slug',
        'type',
        'subject',
        'body',
        'variables',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($template) {
            if (empty($template->slug)) {
                $template->slug = Str::slug($template->name);
            }
        });
    }

    /**
     * Get the default template this was based on.
     */
    public function defaultTemplate(): BelongsTo
    {
        return $this->belongsTo(EmailTemplateDefault::class, 'default_template_id');
    }

    /**
     * Replace variables in the template
     *
     * @param array $data
     * @return array
     */
    public function compile(array $data): array
    {
        $subject = $this->subject;
        $body = $this->body;

        foreach ($data as $key => $value) {
            $subject = str_replace("{{$key}}", $value, $subject);
            $body = str_replace("{{$key}}", $value, $body);
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    /**
     * Create from default template
     *
     * @param EmailTemplateDefault $default
     * @param int $userId
     * @return self
     */
    public static function createFromDefault(EmailTemplateDefault $default, int $userId): self
    {
        return self::create([
            'user_id' => $userId,
            'default_template_id' => $default->id,
            'name' => $default->name . ' (Custom)',
            'slug' => Str::slug($default->name . '-' . $userId . '-' . time()),
            'type' => $default->type,
            'subject' => $default->subject,
            'body' => $default->body,
            'variables' => $default->variables,
            'is_active' => true,
        ]);
    }

    /**
     * Get template for user by type
     *
     * @param string $type
     * @param int $userId
     * @return self|EmailTemplateDefault|null
     */
    public static function getForUser(string $type, int $userId)
    {
        // First check for user's custom template
        // Use withoutGlobalScope to bypass user filtering since we're explicitly providing userId
        $userTemplate = self::withoutGlobalScope('user')
                           ->where('user_id', $userId)
                           ->where('type', $type)
                           ->where('is_active', true)
                           ->first();

        if ($userTemplate) {
            return $userTemplate;
        }

        // Fall back to default template
        return EmailTemplateDefault::getByType($type);
    }

    /**
     * Scope to get active templates
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get templates by type
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Generate a unique slug for the template
     *
     * @param string $name
     * @param int|null $userId
     * @return string
     */
    public static function generateUniqueSlug(string $name, ?int $userId = null): string
    {
        $slug = Str::slug($name);
        $originalSlug = $slug;
        $counter = 1;

        // Check if slug exists for this user
        $query = self::withoutGlobalScope('user')->where('slug', $slug);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        while ($query->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $query = self::withoutGlobalScope('user')->where('slug', $slug);

            if ($userId) {
                $query->where('user_id', $userId);
            }

            $counter++;
        }

        return $slug;
    }

    /**
     * Extract variables from template content
     *
     * @param string $content
     * @return array
     */
    public static function extractVariables(string $content): array
    {
        preg_match_all('/\{([^}]+)\}/', $content, $matches);
        return $matches[1] ?? [];
    }
}