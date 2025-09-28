<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Event;
use App\Models\Client;
use App\Models\EmailTemplate;
use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Services\RecurringEventService;
use App\Services\EmailTemplateService;
use App\Services\EmailAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

class Phase2IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected RecurringEventService $recurringService;
    protected EmailTemplateService $templateService;
    protected EmailAnalyticsService $analyticsService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->recurringService = new RecurringEventService();
        $this->templateService = new EmailTemplateService();
        $this->analyticsService = new EmailAnalyticsService();
    }

    /**
     * Test complete workflow: recurring event creation → template usage → analytics tracking
     */
    public function test_complete_phase2_workflow_integration(): void
    {
        // Step 1: Create a recurring event
        $parentEvent = Event::factory()->create([
            'name' => 'Weekly Team Meeting',
            'event_date' => Carbon::parse('2025-10-07'),
            'event_time' => '14:00:00',
            'is_recurring' => true,
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => Carbon::parse('2025-10-28'),
        ]);

        $recurringEvents = $this->recurringService->createRecurringEvents($parentEvent);

        $this->assertCount(3, $recurringEvents); // Oct 14, 21, 28

        // Step 2: Register participants for the first recurring event
        $event = $recurringEvents->first();
        $participants = Client::factory()->count(5)->create([
            'event_id' => $event->id,
        ]);

        // Step 3: Use custom email template for reminders
        $template = EmailTemplate::factory()->create([
            'name' => 'Custom Reminder',
            'type' => 'reminder_5_days',
            'subject' => 'Reminder: {{event_title}} on {{event_date}}',
            'body' => '<p>Hi {{participant_name}},</p><p>This is a reminder for {{event_title}}.</p>',
            'is_active' => true,
        ]);

        // Step 4: Send emails using the template
        foreach ($participants as $participant) {
            $rendered = $this->templateService->renderTemplate($template, $event, $participant);

            $emailLog = $this->analyticsService->trackEmailSent([
                'event_id' => $event->id,
                'client_id' => $participant->id,
                'email_type' => 'reminder',
                'recipient_email' => $participant->email,
                'subject' => $rendered['subject'],
                'metadata' => ['template_id' => $template->id],
            ]);

            $this->assertInstanceOf(EmailLog::class, $emailLog);
            $this->assertEquals('sent', $emailLog->status);

            // Simulate email delivery
            $this->analyticsService->trackDelivery($emailLog, 'delivered');

            // Simulate 60% open rate
            if (rand(1, 10) <= 6) {
                $this->analyticsService->trackOpen($emailLog);

                // Simulate 30% click rate
                if (rand(1, 10) <= 3) {
                    $this->analyticsService->trackClick($emailLog, 'https://example.com/meeting');
                }
            }
        }

        // Step 5: Verify analytics
        $eventStats = $this->analyticsService->getEventStatistics($event);

        $this->assertEquals(5, $eventStats['total_sent']);
        $this->assertEquals(5, $eventStats['delivered']);
        $this->assertGreaterThan(0, $eventStats['opened']);
        $this->assertGreaterThanOrEqual(0, $eventStats['clicked']);
    }

    /**
     * Test recurring event modification cascade
     */
    public function test_recurring_event_modification_cascade(): void
    {
        $parentEvent = Event::factory()->create([
            'name' => 'Monthly Review',
            'event_date' => Carbon::parse('2025-10-07'),
            'event_time' => '10:00:00',
            'meeting_link' => 'https://old-link.com',
            'is_recurring' => true,
            'recurrence_pattern' => 'monthly',
            'recurrence_end_date' => Carbon::parse('2025-12-07'),
        ]);

        $recurringEvents = $this->recurringService->createRecurringEvents($parentEvent);

        // Modify parent event
        $modifications = [
            'meeting_link' => 'https://new-link.com',
            'event_time' => '11:00:00',
        ];

        $this->recurringService->modifyRecurringEvents($parentEvent, $modifications, 'all');

        // Verify all events were updated
        foreach ($recurringEvents as $event) {
            $event->refresh();
            $this->assertEquals('https://new-link.com', $event->meeting_link);
            $this->assertEquals('11:00:00', $event->event_time);
        }
    }

    /**
     * Test template variable substitution with real data
     */
    public function test_template_variable_substitution_integration(): void
    {
        $event = Event::factory()->create([
            'name' => 'Product Launch',
            'event_date' => Carbon::parse('2025-11-15'),
            'event_time' => '15:30:00',
            'timezone' => 'America/New_York',
            'meeting_link' => 'https://zoom.us/launch',
        ]);

        $client = Client::factory()->create([
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
            'event_id' => $event->id,
        ]);

        $template = EmailTemplate::factory()->create([
            'subject' => '{{event_title}} - Important Update',
            'body' => '<p>Dear {{participant_name}},</p>
                      <p>{{event_title}} is scheduled for {{event_date}} at {{event_time}} {{timezone}}.</p>
                      <p>Join here: {{meeting_link}}</p>',
        ]);

        $rendered = $this->templateService->renderTemplate($template, $event, $client);

        $this->assertStringContainsString('Product Launch', $rendered['subject']);
        $this->assertStringContainsString('Jane Smith', $rendered['body']);
        $this->assertStringContainsString('November 15, 2025', $rendered['body']);
        $this->assertStringContainsString('https://zoom.us/launch', $rendered['body']);
    }

    /**
     * Test analytics aggregation across multiple events
     */
    public function test_analytics_aggregation_across_events(): void
    {
        // Create multiple events with email logs
        $events = Event::factory()->count(3)->create();

        foreach ($events as $event) {
            EmailLog::factory()->count(10)->create([
                'event_id' => $event->id,
                'status' => 'delivered',
                'sent_at' => now()->subDays(rand(1, 30)),
            ]);

            EmailLog::factory()->count(5)->create([
                'event_id' => $event->id,
                'status' => 'delivered',
                'opened_at' => now()->subDays(rand(1, 30)),
                'sent_at' => now()->subDays(rand(1, 30)),
            ]);
        }

        $globalStats = $this->analyticsService->getGlobalStatistics(
            now()->subMonth(),
            now()
        );

        $this->assertEquals(45, $globalStats['summary']['total_sent']);
        $this->assertEquals(45, $globalStats['summary']['delivered']);
        $this->assertEquals(15, $globalStats['summary']['opened']);
        $this->assertArrayHasKey('open_rate', $globalStats['rates']);
    }

    /**
     * Test email campaign with template and tracking
     */
    public function test_email_campaign_with_template_and_tracking(): void
    {
        $event = Event::factory()->create([
            'event_date' => now()->addDays(5),
        ]);

        $participants = Client::factory()->count(10)->create([
            'event_id' => $event->id,
        ]);

        // Create campaign
        $campaign = EmailCampaign::create([
            'event_id' => $event->id,
            'campaign_type' => 'reminder_5day',
            'status' => 'scheduled',
            'scheduled_at' => now(),
            'metadata' => [
                'template_used' => 'reminder_5_days',
                'total_recipients' => $participants->count(),
            ],
        ]);

        // Get template
        $template = $this->templateService->getTemplateForType('reminder_5_days');
        $this->assertNotNull($template);

        // Send emails and track
        foreach ($participants as $participant) {
            $rendered = $this->templateService->renderTemplate($template, $event, $participant);

            $emailLog = $this->analyticsService->trackEmailSent([
                'event_id' => $event->id,
                'client_id' => $participant->id,
                'campaign_id' => $campaign->id,
                'email_type' => 'reminder',
                'recipient_email' => $participant->email,
                'subject' => $rendered['subject'],
            ]);

            $this->assertNotNull($emailLog->sent_at);
        }

        // Verify campaign stats
        $campaignStats = $this->analyticsService->getCampaignStatistics($campaign);

        $this->assertEquals(10, $campaignStats['total_recipients']);
        $this->assertEquals('reminder_5day', $campaignStats['campaign_type']);
    }

    /**
     * Test participant engagement tracking over time
     */
    public function test_participant_engagement_tracking(): void
    {
        $client = Client::factory()->create();

        // Create email history for the participant
        $emailHistory = [
            ['days_ago' => 30, 'opened' => true, 'clicked' => false],
            ['days_ago' => 25, 'opened' => true, 'clicked' => true],
            ['days_ago' => 20, 'opened' => false, 'clicked' => false],
            ['days_ago' => 15, 'opened' => true, 'clicked' => true],
            ['days_ago' => 10, 'opened' => true, 'clicked' => false],
            ['days_ago' => 5, 'opened' => true, 'clicked' => true],
        ];

        foreach ($emailHistory as $history) {
            $emailLog = EmailLog::factory()->create([
                'client_id' => $client->id,
                'sent_at' => now()->subDays($history['days_ago']),
                'opened_at' => $history['opened'] ? now()->subDays($history['days_ago'] - 1) : null,
                'clicked_at' => $history['clicked'] ? now()->subDays($history['days_ago'] - 1) : null,
            ]);
        }

        $engagement = $this->analyticsService->getParticipantEngagement($client);

        $this->assertEquals($client->id, $engagement['participant']['id']);
        $this->assertEquals(6, $engagement['summary']['total_received']);
        $this->assertEquals(5, $engagement['summary']['opened']);
        $this->assertEquals(3, $engagement['summary']['clicked']);
        $this->assertGreaterThan(0, $engagement['summary']['engagement_score']);
        $this->assertNotEmpty($engagement['engagement_timeline']);
    }

    /**
     * Test cancellation of recurring events with email notifications
     */
    public function test_recurring_event_cancellation_with_notifications(): void
    {
        $parentEvent = Event::factory()->create([
            'name' => 'Training Session',
            'event_date' => Carbon::parse('2025-11-01'),
            'is_recurring' => true,
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => Carbon::parse('2025-11-22'),
        ]);

        $recurringEvents = $this->recurringService->createRecurringEvents($parentEvent);

        // Add participants to all events
        foreach ($recurringEvents as $event) {
            Client::factory()->count(3)->create(['event_id' => $event->id]);
        }

        // Cancel all future events
        $this->recurringService->cancelRecurringEvents($parentEvent, 'future', 'Budget constraints');

        // Verify events are cancelled
        foreach ($recurringEvents as $event) {
            $event->refresh();
            if ($event->event_date->greaterThan(now())) {
                $this->assertEquals('cancelled', $event->status);
                $this->assertEquals('Budget constraints', $event->cancellation_reason);
            }
        }

        // Verify cancellation template can be used
        $template = $this->templateService->getTemplateForType('event_cancelled');
        $this->assertNotNull($template);
        $this->assertEquals('event_cancelled', $template->type);
    }

    /**
     * Test email analytics report generation
     */
    public function test_analytics_report_generation(): void
    {
        $event = Event::factory()->create();

        // Create diverse email data
        EmailLog::factory()->count(20)->create([
            'event_id' => $event->id,
            'email_type' => 'reminder',
            'status' => 'delivered',
            'sent_at' => now()->subDays(3),
        ]);

        EmailLog::factory()->count(10)->create([
            'event_id' => $event->id,
            'email_type' => 'follow_up',
            'status' => 'delivered',
            'sent_at' => now()->subDays(1),
            'opened_at' => now(),
        ]);

        EmailLog::factory()->count(5)->create([
            'event_id' => $event->id,
            'email_type' => 'reminder',
            'status' => 'failed',
            'sent_at' => now()->subDays(2),
        ]);

        $report = $this->analyticsService->generateReport([
            'start_date' => now()->subWeek(),
            'end_date' => now(),
            'event_id' => $event->id,
        ]);

        $this->assertArrayHasKey('statistics', $report);
        $this->assertArrayHasKey('daily_breakdown', $report);
        $this->assertEquals(35, $report['statistics']['total_sent']);
        $this->assertEquals(30, $report['statistics']['delivered']);
        $this->assertEquals(5, $report['statistics']['failed']);
    }

    /**
     * Test API endpoints integration
     */
    public function test_api_endpoints_integration(): void
    {
        $event = Event::factory()->create();
        EmailLog::factory()->count(10)->create(['event_id' => $event->id]);

        // Test analytics API
        $response = $this->getJson('/api/analytics/event/' . $event->id);
        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_sent',
                    'delivered',
                    'open_rate',
                    'click_rate',
                ],
            ]);

        // Test template API
        $response = $this->getJson('/api/templates');
        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'name', 'type', 'subject']],
            ]);

        // Test recurring event API
        $response = $this->postJson('/api/events/recurring', [
            'name' => 'API Test Event',
            'event_date' => '2025-12-01',
            'event_time' => '10:00:00',
            'recurrence_pattern' => 'weekly',
            'recurrence_end_date' => '2025-12-15',
        ]);
        $response->assertCreated();
    }
}