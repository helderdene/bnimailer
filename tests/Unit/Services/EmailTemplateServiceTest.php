<?php

use App\Mail\TemplatedEmail;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\Client;
use App\Services\EmailTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->service = new EmailTemplateService();
});

test('creates email template with required fields', function () {
    $template = $this->service->createTemplate([
        'name' => 'Welcome Email',
        'slug' => 'welcome-email',
        'type' => 'reminder_5_days',
        'subject' => 'Welcome to {{event_title}}',
        'body' => 'Hello {{participant_name}}, welcome to our event!',
        'variables' => ['participant_name', 'event_title'],
    ]);

    expect($template)->toBeInstanceOf(EmailTemplate::class)
        ->and($template->name)->toBe('Welcome Email')
        ->and($template->slug)->toBe('welcome-email')
        ->and($template->type)->toBe('reminder_5_days')
        ->and($template->variables)->toContain('participant_name', 'event_title');
});

test('generates unique slug if not provided', function () {
    $template = $this->service->createTemplate([
        'name' => 'Test Template Name',
        'type' => 'reminder_1_day',
        'subject' => 'Test Subject',
        'body' => 'Test Body',
    ]);

    expect($template->slug)->toBe('test-template-name');
});

test('updates existing template', function () {
    $template = EmailTemplate::factory()->create([
        'name' => 'Original Name',
        'subject' => 'Original Subject',
    ]);

    $updated = $this->service->updateTemplate($template, [
        'name' => 'Updated Name',
        'subject' => 'Updated Subject',
    ]);

    expect($updated->name)->toBe('Updated Name')
        ->and($updated->subject)->toBe('Updated Subject');
});

test('renders template with variable substitution', function () {
    $template = EmailTemplate::factory()->create([
        'subject' => 'Welcome to {{event_title}}',
        'body' => '<p>Hello {{participant_name}},</p><p>You are registered for {{event_title}} on {{event_date}}.</p><p>Meeting link: {{meeting_link}}</p>',
        'variables' => ['participant_name', 'event_title', 'event_date', 'meeting_link'],
    ]);

    $event = Event::factory()->create([
        'name' => 'Weekly Team Meeting',
        'event_date' => '2025-10-07',
        'meeting_link' => 'https://zoom.us/meeting/123',
    ]);

    $client = Client::factory()->create([
        'name' => 'John Doe',
        'event_id' => $event->id,
    ]);

    $rendered = $this->service->renderTemplate($template, $event, $client);

    expect($rendered['subject'])->toBe('Welcome to Weekly Team Meeting')
        ->and($rendered['body'])->toContain('Hello John Doe')
        ->and($rendered['body'])->toContain('Weekly Team Meeting')
        ->and($rendered['body'])->toContain('October 7, 2025')
        ->and($rendered['body'])->toContain('https://zoom.us/meeting/123');
});

test('handles missing variables gracefully', function () {
    $template = EmailTemplate::factory()->create([
        'subject' => 'Event: {{event_title}}',
        'body' => 'Hello {{participant_name}}, {{undefined_variable}}',
    ]);

    $event = Event::factory()->create(['name' => 'Test Event']);
    $client = Client::factory()->create(['name' => 'Jane Doe']);

    $rendered = $this->service->renderTemplate($template, $event, $client);

    expect($rendered['subject'])->toBe('Event: Test Event')
        ->and($rendered['body'])->toContain('Hello Jane Doe')
        ->and($rendered['body'])->toContain('{{undefined_variable}}'); // Undefined variables remain unchanged
});

test('validates template syntax before saving', function () {
    $result = $this->service->validateTemplate([
        'subject' => 'Welcome to {{event_title',  // Missing closing brackets
        'body' => 'Hello {{participant_name}}',
    ]);

    expect($result['valid'])->toBeFalse()
        ->and($result['errors'])->toContain('Invalid template syntax in subject: Unclosed variable brackets');
});

test('previews template with mock data', function () {
    $template = EmailTemplate::factory()->create([
        'subject' => 'Reminder: {{event_title}}',
        'body' => 'Dear {{participant_name}}, this is a reminder for {{event_title}} on {{event_date}}.',
    ]);

    $preview = $this->service->previewTemplate($template, [
        'participant_name' => 'Sample User',
        'event_title' => 'Sample Event',
        'event_date' => 'January 1, 2025',
    ]);

    expect($preview['subject'])->toBe('Reminder: Sample Event')
        ->and($preview['body'])->toContain('Dear Sample User')
        ->and($preview['body'])->toContain('Sample Event')
        ->and($preview['body'])->toContain('January 1, 2025');
});

test('lists available variables for template type', function () {
    $variables = $this->service->getAvailableVariables('reminder_5_days');

    expect($variables)->toBeArray()
        ->and($variables)->toContain(
            'participant_name',
            'participant_email',
            'event_title',
            'event_date',
            'event_time',
            'meeting_link',
            'custom_message'
        );
});

test('clones existing template', function () {
    $original = EmailTemplate::factory()->create([
        'name' => 'Original Template',
        'slug' => 'original-template',
    ]);

    $cloned = $this->service->cloneTemplate($original, 'Cloned Template');

    expect($cloned->name)->toBe('Cloned Template')
        ->and($cloned->slug)->toBe('cloned-template')
        ->and($cloned->subject)->toBe($original->subject)
        ->and($cloned->body)->toBe($original->body)
        ->and($cloned->type)->toBe($original->type);
});

test('deactivates template', function () {
    $template = EmailTemplate::factory()->create(['is_active' => true]);

    $this->service->deactivateTemplate($template);

    expect($template->fresh()->is_active)->toBeFalse();
});

test('gets default template for type if custom not found', function () {
    // No custom template exists
    $template = $this->service->getTemplateForType('reminder_5_days');

    expect($template)->toBeInstanceOf(EmailTemplate::class)
        ->and($template->type)->toBe('reminder_5_days')
        ->and($template->is_default)->toBeTrue();
});

test('sends test email with template', function () {
    Mail::fake();

    $template = EmailTemplate::factory()->create([
        'subject' => 'Test Email: {{event_title}}',
        'body' => 'This is a test email for {{event_title}}.',
    ]);

    $event = Event::factory()->create(['name' => 'Test Event']);

    $result = $this->service->sendTestEmail($template, 'test@example.com', $event);

    expect($result)->toBeTrue();

    Mail::assertSent(TemplatedEmail::class, function (TemplatedEmail $mail) {
        return $mail->hasTo('test@example.com') &&
               str_contains($mail->emailSubject, 'Test Email: Test Event');
    });
});