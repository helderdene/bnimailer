<?php

namespace Tests\Feature;

use App\Models\EmailTemplate;
use App\Models\EmailTemplateDefault;
use App\Models\User;
use App\Services\EmailTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class EmailTemplateCopyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create default templates
        $this->createDefaultTemplates();
    }

    protected function createDefaultTemplates()
    {
        EmailTemplateDefault::create([
            'name' => '5 Days Before Event Reminder',
            'subject' => 'Reminder: {{event_name}} in 5 days',
            'body' => 'Hello {{participant_name}}, this is a reminder that {{event_name}} is coming up in 5 days.',
            'type' => EmailTemplateDefault::TYPE_REMINDER_5_DAYS,
            'variables' => ['event_name', 'participant_name'],
            'description' => 'Sent 5 days before the event'
        ]);

        EmailTemplateDefault::create([
            'name' => '1 Day Before Event Reminder',
            'subject' => 'Tomorrow: {{event_name}}',
            'body' => 'Hi {{participant_name}}, {{event_name}} is tomorrow!',
            'type' => EmailTemplateDefault::TYPE_REMINDER_1_DAY,
            'variables' => ['event_name', 'participant_name'],
            'description' => 'Sent 1 day before the event'
        ]);
    }

    public function test_user_can_copy_default_template()
    {
        $user = User::factory()->create();
        Auth::login($user);

        $defaultTemplate = EmailTemplateDefault::where('type', EmailTemplateDefault::TYPE_REMINDER_5_DAYS)->first();

        $userTemplate = EmailTemplate::createFromDefault($defaultTemplate, $user->id);

        $this->assertDatabaseHas('email_templates', [
            'user_id' => $user->id,
            'default_template_id' => $defaultTemplate->id,
            'type' => $defaultTemplate->type,
            'is_active' => true
        ]);

        $this->assertEquals($defaultTemplate->subject, $userTemplate->subject);
        $this->assertEquals($defaultTemplate->body, $userTemplate->body);
        $this->assertStringContainsString('(Custom)', $userTemplate->name);
    }

    public function test_user_template_is_used_over_default()
    {
        $user = User::factory()->create();
        Auth::login($user);

        // No custom template yet, should get default
        $template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user->id);
        $this->assertInstanceOf(EmailTemplateDefault::class, $template);

        // Create custom template
        $defaultTemplate = EmailTemplateDefault::where('type', EmailTemplateDefault::TYPE_REMINDER_5_DAYS)->first();
        $userTemplate = EmailTemplate::createFromDefault($defaultTemplate, $user->id);
        $userTemplate->subject = 'My Custom Subject';
        $userTemplate->save();

        // Now should get user's custom template
        $template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user->id);
        $this->assertInstanceOf(EmailTemplate::class, $template);
        $this->assertEquals('My Custom Subject', $template->subject);
        $this->assertEquals($user->id, $template->user_id);
    }

    public function test_copy_on_write_when_user_customizes()
    {
        $user = User::factory()->create();
        Auth::login($user);

        $service = new EmailTemplateService();

        // Get template (should be default)
        $template = $service->getTemplateForUser(EmailTemplateDefault::TYPE_REMINDER_1_DAY, $user);
        $this->assertInstanceOf(EmailTemplateDefault::class, $template);

        // Customize it (should trigger copy-on-write)
        $customized = $service->customizeTemplate(
            EmailTemplateDefault::TYPE_REMINDER_1_DAY,
            $user,
            [
                'subject' => 'Custom: Event Tomorrow!',
                'body' => 'Custom body text'
            ]
        );

        $this->assertInstanceOf(EmailTemplate::class, $customized);
        $this->assertEquals($user->id, $customized->user_id);
        $this->assertEquals('Custom: Event Tomorrow!', $customized->subject);
        $this->assertEquals('Custom body text', $customized->body);

        // Next get should return the customized version
        $template = $service->getTemplateForUser(EmailTemplateDefault::TYPE_REMINDER_1_DAY, $user);
        $this->assertInstanceOf(EmailTemplate::class, $template);
        $this->assertEquals('Custom: Event Tomorrow!', $template->subject);
    }

    public function test_each_user_has_isolated_templates()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $defaultTemplate = EmailTemplateDefault::where('type', EmailTemplateDefault::TYPE_REMINDER_5_DAYS)->first();

        // User 1 customizes
        Auth::login($user1);
        $template1 = EmailTemplate::createFromDefault($defaultTemplate, $user1->id);
        $template1->subject = 'User 1 Custom Subject';
        $template1->save();

        // User 2 customizes differently
        Auth::login($user2);
        $template2 = EmailTemplate::createFromDefault($defaultTemplate, $user2->id);
        $template2->subject = 'User 2 Different Subject';
        $template2->save();

        // Verify isolation
        $user1Template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user1->id);
        $user2Template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user2->id);

        $this->assertEquals('User 1 Custom Subject', $user1Template->subject);
        $this->assertEquals('User 2 Different Subject', $user2Template->subject);
    }

    public function test_template_variable_replacement()
    {
        $user = User::factory()->create();
        $defaultTemplate = EmailTemplateDefault::where('type', EmailTemplateDefault::TYPE_REMINDER_5_DAYS)->first();

        $compiled = $defaultTemplate->compile([
            'event_name' => 'Weekly Team Meeting',
            'participant_name' => 'John Doe'
        ]);

        $this->assertEquals('Reminder: Weekly Team Meeting in 5 days', $compiled['subject']);
        $this->assertStringContainsString('Hello John Doe', $compiled['body']);
        $this->assertStringContainsString('Weekly Team Meeting is coming up', $compiled['body']);
    }

    public function test_inactive_templates_are_not_returned()
    {
        $user = User::factory()->create();
        Auth::login($user);

        $defaultTemplate = EmailTemplateDefault::where('type', EmailTemplateDefault::TYPE_REMINDER_5_DAYS)->first();
        $userTemplate = EmailTemplate::createFromDefault($defaultTemplate, $user->id);

        // Template is active, should be returned
        $template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user->id);
        $this->assertInstanceOf(EmailTemplate::class, $template);

        // Deactivate template
        $userTemplate->is_active = false;
        $userTemplate->save();

        // Should now fall back to default
        $template = EmailTemplate::getForUser(EmailTemplateDefault::TYPE_REMINDER_5_DAYS, $user->id);
        $this->assertInstanceOf(EmailTemplateDefault::class, $template);
    }
}