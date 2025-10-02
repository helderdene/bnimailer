<?php

namespace Tests\Feature\Api;

use App\Models\EmailJobTag;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailJobStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /**
     * Test getting email job statistics.
     */
    public function test_can_get_email_job_statistics(): void
    {
        $this->actingAs($this->user);

        // Create email job tags
        for ($i = 0; $i < 10; $i++) {
            EmailJobTag::create([
                'job_id' => 'job_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'reminder',
                'created_at' => now(),
            ]);
        }

        for ($i = 0; $i < 5; $i++) {
            EmailJobTag::create([
                'job_id' => 'follow_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'follow_up',
                'created_at' => now(),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            EmailJobTag::create([
                'job_id' => 'failed_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'reminder',
                'failed_at' => now(),
                'created_at' => now(),
            ]);
        }

        $response = $this->getJson('/api/horizon/email-stats');

        $response->assertOk()
            ->assertJsonStructure([
                'total_jobs',
                'by_tag',
                'failed_jobs',
                'success_rate',
            ]);

        $data = $response->json();
        $this->assertEquals(18, $data['total_jobs']);
        $this->assertEquals(13, $data['by_tag']['reminder']);
        $this->assertEquals(5, $data['by_tag']['follow_up']);
        $this->assertEquals(3, $data['failed_jobs']);
    }

    /**
     * Test getting email job statistics by campaign.
     */
    public function test_can_get_stats_by_campaign(): void
    {
        $this->actingAs($this->user);

        for ($i = 0; $i < 5; $i++) {
            EmailJobTag::create([
                'job_id' => 'camp1_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'campaign_id' => 1,
                'created_at' => now(),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            EmailJobTag::create([
                'job_id' => 'camp2_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'campaign_id' => 2,
                'created_at' => now(),
            ]);
        }

        for ($i = 0; $i < 2; $i++) {
            EmailJobTag::create([
                'job_id' => 'camp1_failed_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'campaign_id' => 1,
                'failed_at' => now(),
                'created_at' => now(),
            ]);
        }

        $response = $this->getJson('/api/horizon/email-stats/campaign/1');

        $response->assertOk()
            ->assertJsonStructure([
                'campaign_id',
                'total_jobs',
                'failed_jobs',
                'success_rate',
                'by_tag',
            ]);

        $data = $response->json();
        $this->assertEquals(1, $data['campaign_id']);
        $this->assertEquals(7, $data['total_jobs']);
        $this->assertEquals(2, $data['failed_jobs']);
    }

    /**
     * Test getting email job statistics with date range filter.
     */
    public function test_can_filter_stats_by_date_range(): void
    {
        $this->actingAs($this->user);

        // Old jobs
        for ($i = 0; $i < 5; $i++) {
            EmailJobTag::create([
                'job_id' => 'old_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'created_at' => now()->subDays(10),
            ]);
        }

        // Recent jobs
        for ($i = 0; $i < 3; $i++) {
            EmailJobTag::create([
                'job_id' => 'recent_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'created_at' => now()->subDays(2),
            ]);
        }

        $response = $this->getJson('/api/horizon/email-stats?' . http_build_query([
            'from' => now()->subDays(5)->toDateString(),
            'to' => now()->toDateString(),
        ]));

        $response->assertOk();

        $data = $response->json();
        $this->assertEquals(3, $data['total_jobs']);
    }

    /**
     * Test getting email delivery statistics.
     */
    public function test_can_get_delivery_statistics(): void
    {
        $this->actingAs($this->user);

        // Create email logs with different statuses
        EmailLog::factory()->count(10)->create(['status' => 'sent']);
        EmailLog::factory()->count(3)->create(['status' => 'failed']);
        EmailLog::factory()->count(2)->create(['status' => 'pending']);
        EmailLog::factory()->count(1)->create(['status' => 'cancelled']);

        $response = $this->getJson('/api/horizon/email-delivery-stats');

        $response->assertOk()
            ->assertJsonStructure([
                'total_emails',
                'by_status',
                'delivery_rate',
                'failure_rate',
            ]);

        $data = $response->json();
        $this->assertEquals(16, $data['total_emails']);
        $this->assertEquals(10, $data['by_status']['sent']);
        $this->assertEquals(3, $data['by_status']['failed']);
        $this->assertEquals(62.5, $data['delivery_rate']); // 10/16 * 100
    }

    /**
     * Test getting hourly email statistics.
     */
    public function test_can_get_hourly_stats(): void
    {
        $this->actingAs($this->user);

        // Create jobs at different hours
        for ($i = 0; $i < 5; $i++) {
            EmailJobTag::create([
                'job_id' => 'hour10_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'created_at' => now()->setHour(10),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            EmailJobTag::create([
                'job_id' => 'hour14_' . $i,
                'job_class' => 'App\\Jobs\\TestJob',
                'tag' => 'test',
                'created_at' => now()->setHour(14),
            ]);
        }

        $response = $this->getJson('/api/horizon/email-stats/hourly');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'hour',
                        'count',
                    ],
                ],
            ]);
    }

    /**
     * Test getting top failing jobs.
     */
    public function test_can_get_top_failing_jobs(): void
    {
        $this->actingAs($this->user);

        for ($i = 0; $i < 5; $i++) {
            EmailJobTag::create([
                'job_id' => 'job1_' . $i,
                'job_class' => 'App\\Jobs\\EmailJob1',
                'tag' => 'test',
                'failed_at' => now(),
                'created_at' => now(),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            EmailJobTag::create([
                'job_id' => 'job2_' . $i,
                'job_class' => 'App\\Jobs\\EmailJob2',
                'tag' => 'test',
                'failed_at' => now(),
                'created_at' => now(),
            ]);
        }

        EmailJobTag::create([
            'job_id' => 'job3_1',
            'job_class' => 'App\\Jobs\\EmailJob3',
            'tag' => 'test',
            'failed_at' => now(),
            'created_at' => now(),
        ]);

        $response = $this->getJson('/api/horizon/email-stats/top-failures');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'job_class',
                        'failure_count',
                        'last_failure',
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertEquals('App\\Jobs\\EmailJob1', $data[0]['job_class']);
        $this->assertEquals(5, $data[0]['failure_count']);
    }

    /**
     * Test authentication required for statistics endpoints.
     */
    public function test_authentication_required_for_stats(): void
    {
        $response = $this->getJson('/api/horizon/email-stats');
        $response->assertUnauthorized();

        $response = $this->getJson('/api/horizon/email-delivery-stats');
        $response->assertUnauthorized();

        $response = $this->getJson('/api/horizon/email-stats/hourly');
        $response->assertUnauthorized();
    }
}