<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\Client;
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
        'event_date' => 'Date of the event',
        'event_time' => 'Time of the event',
        'timezone' => 'Event timezone',
        'meeting_link' => 'Meeting link URL',
        'custom_message' => 'Custom message content',
        'cancellation_reason' => 'Reason for cancellation',
    ];

    /**
     * Create a new email template.
     */
    public function createTemplate(array $data): EmailTemplate
    {
        // Generate slug if not provided
        if (empty($data['slug'])) {
            $data['slug'] = EmailTemplate::generateUniqueSlug($data['name']);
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
     * Update an existing template.
     */
    public function updateTemplate(EmailTemplate $template, array $data): EmailTemplate
    {
        // Regenerate slug if name changed
        if (isset($data['name']) && $data['name'] !== $template->name && empty($data['slug'])) {
            $data['slug'] = EmailTemplate::generateUniqueSlug($data['name']);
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
     * Render a template with variable substitution.
     */
    public function renderTemplate(EmailTemplate $template, Event $event, Client $client, array $additionalData = []): array
    {
        $variables = $this->prepareVariables($event, $client, $additionalData);

        $renderedSubject = $this->replaceVariables($template->subject, $variables);
        $renderedBody = $this->replaceVariables($template->body, $variables);

        // Only process through Blade if there are no undefined variables left
        if (!str_contains($renderedBody, '{{')) {
            $renderedBody = Blade::render($renderedBody, $variables);
        }

        return [
            'subject' => $renderedSubject,
            'body' => $renderedBody,
        ];
    }

    /**
     * Prepare variables for template rendering.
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
            $variables['event_date'] = $event->event_date->format('F j, Y');
            $variables['event_time'] = Carbon::parse($event->event_time)->format('g:i A');
            $variables['timezone'] = $event->timezone;
            $variables['meeting_link'] = $event->meeting_link ?? '';
        }

        // Merge additional data
        return array_merge($variables, $additionalData);
    }

    /**
     * Replace variables in template content.
     */
    private function replaceVariables(string $content, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value ?? '', $content);
        }

        return $content;
    }

    /**
     * Validate template syntax.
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
     * Preview a template with mock data.
     */
    public function previewTemplate(EmailTemplate $template, array $mockData = []): array
    {
        // Use mock data or generate defaults
        $defaultMockData = [
            'participant_name' => $mockData['participant_name'] ?? 'John Doe',
            'participant_email' => $mockData['participant_email'] ?? 'john.doe@example.com',
            'event_title' => $mockData['event_title'] ?? 'Sample Event',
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
     * Get available variables for a template type.
     */
    public function getAvailableVariables(string $type = null): array
    {
        // Return all available variables with descriptions
        return array_keys(self::AVAILABLE_VARIABLES);
    }

    /**
     * Get variable descriptions.
     */
    public function getVariableDescriptions(): array
    {
        return self::AVAILABLE_VARIABLES;
    }

    /**
     * Clone an existing template.
     */
    public function cloneTemplate(EmailTemplate $template, string $newName): EmailTemplate
    {
        return $template->cloneWithName($newName);
    }

    /**
     * Deactivate a template.
     */
    public function deactivateTemplate(EmailTemplate $template): void
    {
        $template->update(['is_active' => false]);
    }

    /**
     * Activate a template.
     */
    public function activateTemplate(EmailTemplate $template): void
    {
        $template->update(['is_active' => true]);
    }

    /**
     * Get template for a specific type.
     */
    public function getTemplateForType(string $type): ?EmailTemplate
    {
        // First try to get active custom template
        $template = EmailTemplate::active()
            ->ofType($type)
            ->where('is_default', false)
            ->first();

        // If no custom template, get default
        if (!$template) {
            $template = EmailTemplate::ofType($type)
                ->where('is_default', true)
                ->first();
        }

        // If still no template, create a default one
        if (!$template) {
            $template = $this->createDefaultTemplate($type);
        }

        return $template;
    }

    /**
     * Create a default template for a type.
     */
    private function createDefaultTemplate(string $type): EmailTemplate
    {
        $defaults = [
            'reminder_5_days' => [
                'name' => 'Default Welcome Email',
                'subject' => 'Welcome to {{event_title}}',
                'body' => '<p>Hello {{participant_name}},</p><p>You are registered for {{event_title}}.</p>',
            ],
            'reminder_1_day' => [
                'name' => 'Default Reminder',
                'subject' => 'Reminder: {{event_title}}',
                'body' => '<p>Hi {{participant_name}},</p><p>This is a reminder for {{event_title}} tomorrow.</p>',
            ],
            // Add other types as needed
        ];

        $data = $defaults[$type] ?? [
            'name' => 'Default ' . $type,
            'subject' => 'Event Notification',
            'body' => '<p>Hello {{participant_name}},</p><p>This is a notification about {{event_title}}.</p>',
        ];

        return $this->createTemplate(array_merge($data, [
            'type' => $type,
            'is_default' => true,
            'slug' => 'default-' . Str::slug($type),
        ]));
    }

    /**
     * Send a test email with a template.
     */
    public function sendTestEmail(EmailTemplate $template, string $recipientEmail, Event $event = null): bool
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
                'template_id' => $template->id,
                'recipient' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}