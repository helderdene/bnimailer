<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailTemplateDefault extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'email_template_defaults';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'subject',
        'body',
        'type',
        'variables',
        'description',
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
        ];
    }

    /**
     * Email template types
     */
    const TYPE_REMINDER_5_DAYS = 'reminder_5_days';
    const TYPE_REMINDER_1_DAY = 'reminder_1_day';
    const TYPE_ATTENDANCE_YES = 'attendance_yes';
    const TYPE_ATTENDANCE_NO = 'attendance_no';
    const TYPE_FOLLOW_UP = 'follow_up';

    /**
     * Get all available template types
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_REMINDER_5_DAYS => '5 Days Before Event',
            self::TYPE_REMINDER_1_DAY => '1 Day Before Event',
            self::TYPE_ATTENDANCE_YES => 'Attended Event',
            self::TYPE_ATTENDANCE_NO => 'Did Not Attend',
            self::TYPE_FOLLOW_UP => 'Follow-up (1 Day After)',
        ];
    }

    /**
     * Get the user templates based on this default.
     */
    public function userTemplates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class, 'default_template_id');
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
            $subject = str_replace("{{" . $key . "}}", $value, $subject);
            $body = str_replace("{{" . $key . "}}", $value, $body);
        }

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    /**
     * Check if a template exists for the given type
     */
    public static function hasType(string $type): bool
    {
        return in_array($type, array_keys(self::getTypes()));
    }

    /**
     * Get template by type
     */
    public static function getByType(string $type): ?self
    {
        return self::where('type', $type)->first();
    }
}