<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\EmailTemplateDefault;
use App\Models\Event;
use App\Models\Client;
use App\Models\User;
use App\Mail\TemplatedEmail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

class EmailTemplateService
{
    /**
     * Available variables for each template type.
     */
    private const AVAILABLE_VARIABLES = [
        'participant_name' => 'Name of the participant',
        'participant_email' => 'Email of the participant',
        'event_title' => 'Title of the event',
        'event_name' => 'Name of the event (alias for event_title)',
        'event_date' => 'Date of the event',
        'event_time' => 'Time of the event',
        'timezone' => 'Event timezone',
        'meeting_link' => 'Meeting link URL',
        'custom_message' => 'Custom message content',
        'cancellation_reason' => 'Reason for cancellation',
    ];

    /**
     * Get template for a user by type (with user isolation)
     *
     * @param string $type
     * @param User $user
     * @return EmailTemplate|EmailTemplateDefault|null
     */
    public function getTemplateForUser(string $type, User $user)
    {
        // First check for user's custom template
        // Use withoutGlobalScope since we're explicitly passing the user
        $userTemplate = EmailTemplate::withoutGlobalScope('user')
                                     ->where('user_id', $user->id)
                                     ->where('type', $type)
                                     ->where('is_active', true)
                                     ->first();

        if ($userTemplate) {
            return $userTemplate;
        }

        // Fall back to default template
        return EmailTemplateDefault::where('type', $type)->first();
    }

    /**
     * Customize a template for a user (copy-on-write)
     *
     * @param string $type
     * @param User $user
     * @param array $customizations
     * @return EmailTemplate
     */
    public function customizeTemplate(string $type, User $user, array $customizations)
    {
        // Check if user already has a custom template
        $existingTemplate = EmailTemplate::where('user_id', $user->id)
                                        ->where('type', $type)
                                        ->first();

        if ($existingTemplate) {
            // Update existing custom template
            $existingTemplate->update($customizations);
            return $existingTemplate;
        }

        // Get the default template
        $defaultTemplate = EmailTemplateDefault::where('type', $type)->first();

        if (!$defaultTemplate) {
            throw new \Exception("Default template not found for type: {$type}");
        }

        // Create a copy for the user
        $userTemplate = EmailTemplate::create([
            'user_id' => $user->id,
            'default_template_id' => $defaultTemplate->id,
            'name' => $customizations['name'] ?? $defaultTemplate->name . ' (Custom)',
            'slug' => Str::slug(($customizations['name'] ?? $defaultTemplate->name) . '-' . $user->id . '-' . time()),
            'type' => $type,
            'subject' => $customizations['subject'] ?? $defaultTemplate->subject,
            'body' => $customizations['body'] ?? $defaultTemplate->body,
            'variables' => $customizations['variables'] ?? $defaultTemplate->variables,
            'is_active' => $customizations['is_active'] ?? true,
        ]);

        return $userTemplate;
    }

    /**
     * Reset a user's template to default
     *
     * @param string $type
     * @param User $user
     * @return bool
     */
    public function resetToDefault(string $type, User $user)
    {
        $userTemplate = EmailTemplate::where('user_id', $user->id)
                                     ->where('type', $type)
                                     ->first();

        if ($userTemplate) {
            return $userTemplate->delete();
        }

        return true;
    }

    /**
     * Create a new email template (legacy support)
     */
    public function createTemplate(array $data): EmailTemplate
    {
        // Ensure user_id is set
        if (!isset($data['user_id']) && auth()->check()) {
            $data['user_id'] = auth()->id();
        }

        // Generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = EmailTemplate::generateUniqueSlug($data['name'], $data['user_id'] ?? null);
        }

        // Extract variables from content if not provided
        if (empty($data['variables'])) {
            $subjectVars = EmailTemplate::extractVariables($data['subject'] ?? '');
            $bodyVars = EmailTemplate::extractVariables($data['body'] ?? '');
            $data['variables'] = array_unique(array_merge($subjectVars, $bodyVars));
        }

        return EmailTemplate::create($data);
    }

    /**
     * Update an existing template
     */
    public function updateTemplate(EmailTemplate $template, array $data): EmailTemplate
    {
        // Regenerate slug if name changed
        if (isset($data['name']) && $data['name'] !== $template->name && empty($data['slug'])) {
            $data['slug'] = EmailTemplate::generateUniqueSlug($data['name'], $template->user_id);
        }

        // Update variables if content changed
        if (isset($data['subject']) || isset($data['body'])) {
            $subject = $data['subject'] ?? $template->subject;
            $body = $data['body'] ?? $template->body;

            $subjectVars = EmailTemplate::extractVariables($subject);
            $bodyVars = EmailTemplate::extractVariables($body);
            $data['variables'] = array_unique(array_merge($subjectVars, $bodyVars));
        }

        $template->update($data);

        return $template;
    }

    /**
     * Render a template with variable substitution
     */
    public function renderTemplate($template, Event $event, Client $client = null, array $additionalData = []): array
    {
        // Handle both EmailTemplate and EmailTemplateDefault
        if (!($template instanceof EmailTemplate) && !($template instanceof EmailTemplateDefault)) {
            throw new \InvalidArgumentException('Template must be an instance of EmailTemplate or EmailTemplateDefault');
        }

        $variables = $this->prepareVariables($event, $client, $additionalData);

        $renderedSubject = $this->replaceVariables($template->subject, $variables);
        $renderedBody = $this->replaceVariables($template->body, $variables);

        // Only process through Blade if there are no undefined variables left
        if (!str_contains($renderedBody, '{{')) {
            try {
                $renderedBody = Blade::render($renderedBody, $variables);
            } catch (\Exception $e) {
                // If Blade fails, just use the replaced content
            }
        }

        return [
            'subject' => $renderedSubject,
            'body' => $renderedBody,
        ];
    }

    /**
     * Prepare variables for template rendering
     */
    private function prepareVariables(Event $event, Client $client = null, array $additionalData = []): array
    {
        $variables = [];

        // Client variables
        if ($client) {
            $variables['participant_name'] = $client->name;
            $variables['participant_email'] = $client->email;
        }

        // Event variables
        if ($event) {
            $variables['event_title'] = $event->name;
            $variables['event_name'] = $event->name; // alias
            $variables['event_date'] = $event->event_date instanceof Carbon
                ? $event->event_date->format('F j, Y')
                : Carbon::parse($event->event_date)->format('F j, Y');
            $variables['event_time'] = Carbon::parse($event->event_time)->format('g:i A');
            $variables['timezone'] = $event->timezone;
            $variables['meeting_link'] = $event->meeting_link ?? '';
        }

        // Merge additional data
        return array_merge($variables, $additionalData);
    }

    /**
     * Replace variables in template content
     */
    private function replaceVariables(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value ?? '', $content);
        }

        return $content;
    }

    /**
     * Validate template syntax
     */
    public function validateTemplate(array $data): array
    {
        $errors = [];

        // Check for unclosed brackets
        if (isset($data['subject'])) {
            if (substr_count($data['subject'], '{{') !== substr_count($data['subject'], '}}')) {
                $errors[] = 'Invalid template syntax in subject: Unclosed variable brackets';
            }
        }

        if (isset($data['body'])) {
            if (substr_count($data['body'], '{{') !== substr_count($data['body'], '}}')) {
                $errors[] = 'Invalid template syntax in body: Unclosed variable brackets';
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Preview a template with mock data (user-aware)
     */
    public function previewTemplate($template, array $mockData = []): array
    {
        // Handle both EmailTemplate and EmailTemplateDefault
        if (!($template instanceof EmailTemplate) && !($template instanceof EmailTemplateDefault)) {
            throw new \InvalidArgumentException('Template must be an instance of EmailTemplate or EmailTemplateDefault');
        }

        // Use mock data or generate defaults
        $defaultMockData = [
            'participant_name' => $mockData['participant_name'] ?? 'John Doe',
            'participant_email' => $mockData['participant_email'] ?? 'john.doe@example.com',
            'event_title' => $mockData['event_title'] ?? 'Sample Event',
            'event_name' => $mockData['event_name'] ?? 'Sample Event',
            'event_date' => $mockData['event_date'] ?? 'January 15, 2025',
            'event_time' => $mockData['event_time'] ?? '2:00 PM',
            'timezone' => $mockData['timezone'] ?? 'EST',
            'meeting_link' => $mockData['meeting_link'] ?? 'https://example.com/meeting',
            'custom_message' => $mockData['custom_message'] ?? 'This is a custom message.',
            'cancellation_reason' => $mockData['cancellation_reason'] ?? 'Scheduling conflict',
        ];

        $variables = array_merge($defaultMockData, $mockData);

        return [
            'subject' => $this->replaceVariables($template->subject, $variables),
            'body' => $this->replaceVariables($template->body, $variables),
        ];
    }

    /**
     * Get all templates for a user (custom and defaults)
     *
     * @param User $user
     * @return array
     */
    public function getAllTemplatesForUser(User $user)
    {
        $templates = [];

        // Get all template types
        $types = EmailTemplateDefault::getTypes();

        foreach ($types as $type => $label) {
            $template = $this->getTemplateForUser($type, $user);

            if ($template) {
                $templates[] = [
                    'type' => $type,
                    'label' => $label,
                    'is_custom' => $template instanceof EmailTemplate,
                    'template' => $template,
                ];
            }
        }

        return $templates;
    }

    /**
     * Get available variables for a template type
     */
    public function getAvailableVariables(string $type = null): array
    {
        // Return all available variables with descriptions
        return array_keys(self::AVAILABLE_VARIABLES);
    }

    /**
     * Get variable descriptions
     */
    public function getVariableDescriptions(): array
    {
        return self::AVAILABLE_VARIABLES;
    }

    /**
     * Clone an existing template (user-aware)
     */
    public function cloneTemplate(EmailTemplate $template, string $newName): EmailTemplate
    {
        $newTemplate = $template->replicate();
        $newTemplate->name = $newName;
        $newTemplate->slug = Str::slug($newName . '-' . time());

        // Ensure user_id is set
        if (auth()->check() && !$newTemplate->user_id) {
            $newTemplate->user_id = auth()->id();
        }

        $newTemplate->save();

        return $newTemplate;
    }

    /**
     * Deactivate a template
     */
    public function deactivateTemplate(EmailTemplate $template): void
    {
        $template->update(['is_active' => false]);
    }

    /**
     * Activate a template
     */
    public function activateTemplate(EmailTemplate $template): void
    {
        $template->update(['is_active' => true]);
    }

    /**
     * Get template for a specific type and user
     */
    public function getTemplateForType(string $type, User $user = null): ?EmailTemplate
    {
        // If no user provided, use authenticated user
        if (!$user && auth()->check()) {
            $user = auth()->user();
        }

        if ($user) {
            return $this->getTemplateForUser($type, $user);
        }

        // Fall back to default template if no user context
        return EmailTemplateDefault::where('type', $type)->first();
    }

    /**
     * Send a test email with a template
     */
    public function sendTestEmail($template, string $recipientEmail, Event $event = null): bool
    {
        try {
            // Create a test client
            $testClient = new Client([
                'name' => 'Test Recipient',
                'email' => $recipientEmail,
            ]);

            // Use provided event or create a mock one
            if (!$event) {
                $event = new Event([
                    'name' => 'Test Event',
                    'event_date' => now()->addWeek(),
                    'event_time' => '14:00:00',
                    'timezone' => 'America/New_York',
                    'meeting_link' => 'https://example.com/test-meeting',
                ]);
            }

            $rendered = $this->renderTemplate($template, $event, $testClient);

            Mail::to($recipientEmail)->send(new TemplatedEmail(
                $rendered['subject'],
                $rendered['body']
            ));

            return true;
        } catch (\Exception $e) {
            \Log::error('Failed to send test email', [
                'template_id' => $template->id ?? 'default',
                'recipient' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Compile template with data (user-aware)
     *
     * @param string $type
     * @param User $user
     * @param array $data
     * @return array
     */
    public function compileTemplate(string $type, User $user, array $data)
    {
        $template = $this->getTemplateForUser($type, $user);

        if (!$template) {
            throw new \Exception("Template not found for type: {$type}");
        }

        return $template->compile($data);
    }

    /**
     * Toggle template active status
     *
     * @param EmailTemplate $template
     * @return EmailTemplate
     */
    public function toggleTemplateStatus(EmailTemplate $template)
    {
        $template->is_active = !$template->is_active;
        $template->save();

        return $template;
    }

    /**
     * Validate template variables
     *
     * @param string $content
     * @param array $requiredVariables
     * @return array Missing variables
     */
    public function validateTemplateVariables(string $content, array $requiredVariables)
    {
        $missingVariables = [];

        foreach ($requiredVariables as $variable) {
            if (strpos($content, '{{' . $variable . '}}') === false) {
                $missingVariables[] = $variable;
            }
        }

        return $missingVariables;
    }

    /**
     * Duplicate a template for a user
     *
     * @param EmailTemplate $template
     * @param string $newName
     * @return EmailTemplate
     */
    public function duplicateTemplate(EmailTemplate $template, string $newName)
    {
        $newTemplate = $template->replicate();
        $newTemplate->name = $newName;
        $newTemplate->slug = Str::slug($newName . '-' . time());
        $newTemplate->save();

        return $newTemplate;
    }
}