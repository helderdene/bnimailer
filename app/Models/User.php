<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the user's initials.
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relationships
     */

    /**
     * Get the user's events.
     */
    public function events()
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Get the user's clients.
     */
    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    /**
     * Get the user's email jobs.
     */
    public function emailJobs()
    {
        return $this->hasMany(EmailJob::class);
    }

    /**
     * Get the user's email logs.
     */
    public function emailLogs()
    {
        return $this->hasMany(EmailLog::class);
    }

    /**
     * Get the user's custom email templates.
     */
    public function emailTemplates()
    {
        return $this->hasMany(EmailTemplate::class);
    }

    /**
     * Template Management Methods
     */

    /**
     * Get a template for a specific type (user custom or default).
     *
     * @param string $type
     * @return EmailTemplate|EmailTemplateDefault|null
     */
    public function getEmailTemplate(string $type)
    {
        // First check for user's custom template
        $customTemplate = $this->emailTemplates()
            ->where('type', $type)
            ->where('is_active', true)
            ->first();

        if ($customTemplate) {
            return $customTemplate;
        }

        // Fall back to default template
        return EmailTemplateDefault::where('type', $type)->first();
    }

    /**
     * Customize a default template for the user.
     *
     * @param string $type
     * @param array $data
     * @return EmailTemplate
     */
    public function customizeEmailTemplate(string $type, array $data)
    {
        $existingTemplate = $this->emailTemplates()
            ->where('type', $type)
            ->first();

        if ($existingTemplate) {
            $existingTemplate->update($data);
            return $existingTemplate;
        }

        // Get the default template
        $defaultTemplate = EmailTemplateDefault::where('type', $type)->first();

        if (!$defaultTemplate) {
            throw new \Exception("Default template not found for type: {$type}");
        }

        // Create a copy for the user
        return $this->emailTemplates()->create([
            'default_template_id' => $defaultTemplate->id,
            'name' => $data['name'] ?? $defaultTemplate->name . ' (Custom)',
            'slug' => Str::slug(($data['name'] ?? $defaultTemplate->name) . '-' . $this->id . '-' . time()),
            'type' => $type,
            'subject' => $data['subject'] ?? $defaultTemplate->subject,
            'body' => $data['body'] ?? $defaultTemplate->body,
            'variables' => $data['variables'] ?? $defaultTemplate->variables,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    /**
     * Reset a template back to default.
     *
     * @param string $type
     * @return bool
     */
    public function resetEmailTemplateToDefault(string $type)
    {
        $customTemplate = $this->emailTemplates()
            ->where('type', $type)
            ->first();

        if ($customTemplate) {
            return $customTemplate->delete();
        }

        return true;
    }

    /**
     * Check if user has a custom template for a type.
     *
     * @param string $type
     * @return bool
     */
    public function hasCustomEmailTemplate(string $type): bool
    {
        return $this->emailTemplates()
            ->where('type', $type)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * Get all templates for the user (custom + defaults).
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAllEmailTemplates()
    {
        $templates = collect();
        $types = EmailTemplateDefault::getTypes();

        foreach ($types as $type => $label) {
            $template = $this->getEmailTemplate($type);

            if ($template) {
                $templates->push([
                    'type' => $type,
                    'label' => $label,
                    'is_custom' => $template instanceof EmailTemplate,
                    'template' => $template,
                ]);
            }
        }

        return $templates;
    }

    /**
     * Clone a template from another user or default.
     *
     * @param EmailTemplate|EmailTemplateDefault $sourceTemplate
     * @param string $newName
     * @return EmailTemplate
     */
    public function cloneEmailTemplate($sourceTemplate, string $newName)
    {
        return $this->emailTemplates()->create([
            'default_template_id' => $sourceTemplate instanceof EmailTemplateDefault ? $sourceTemplate->id : $sourceTemplate->default_template_id,
            'name' => $newName,
            'slug' => Str::slug($newName . '-' . $this->id . '-' . time()),
            'type' => $sourceTemplate->type,
            'subject' => $sourceTemplate->subject,
            'body' => $sourceTemplate->body,
            'variables' => $sourceTemplate->variables,
            'is_active' => true,
        ]);
    }

    /**
     * Activate or deactivate a custom template.
     *
     * @param string $type
     * @param bool $active
     * @return bool
     */
    public function setEmailTemplateActive(string $type, bool $active)
    {
        $template = $this->emailTemplates()
            ->where('type', $type)
            ->first();

        if ($template) {
            $template->update(['is_active' => $active]);
            return true;
        }

        return false;
    }
}
