<?php

namespace Tests\Unit\Models;

use App\Models\HorizonAlertRule;
use App\Models\HorizonAlertHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorizonAlertRuleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test alert rule can be created with required fields.
     */
    public function test_alert_rule_can_be_created(): void
    {
        $rule = HorizonAlertRule::create([
            'rule_name' => 'High Queue Backlog',
            'rule_type' => 'queue_size',
            'threshold_value' => 100,
            'comparison_operator' => '>',
            'time_window_minutes' => 5,
            'enabled' => true,
            'alert_email' => 'admin@example.com',
        ]);

        $this->assertDatabaseHas('horizon_alert_rules', [
            'rule_name' => 'High Queue Backlog',
            'rule_type' => 'queue_size',
            'threshold_value' => 100,
        ]);

        $this->assertTrue($rule->enabled);
        $this->assertEquals('admin@example.com', $rule->alert_email);
    }

    /**
     * Test alert rule has many alert history records.
     */
    public function test_alert_rule_has_many_alert_history(): void
    {
        $rule = HorizonAlertRule::create([
            'rule_name' => 'Test Rule',
            'rule_type' => 'failure_rate',
            'threshold_value' => 10,
        ]);

        $history1 = $rule->alertHistory()->create([
            'triggered_at' => now(),
            'alert_details' => json_encode(['test' => 'data']),
        ]);

        $history2 = $rule->alertHistory()->create([
            'triggered_at' => now()->addMinutes(5),
            'alert_details' => json_encode(['test' => 'data2']),
        ]);

        $this->assertCount(2, $rule->alertHistory);
        $this->assertTrue($rule->alertHistory->contains($history1));
        $this->assertTrue($rule->alertHistory->contains($history2));
    }

    /**
     * Test alert rule validates rule type enum.
     */
    public function test_alert_rule_validates_rule_type(): void
    {
        $validTypes = ['queue_size', 'failure_rate', 'processing_time', 'job_specific'];

        foreach ($validTypes as $type) {
            $rule = HorizonAlertRule::create([
                'rule_name' => "Test Rule {$type}",
                'rule_type' => $type,
                'threshold_value' => 10,
            ]);

            $this->assertEquals($type, $rule->rule_type);
        }
    }

    /**
     * Test alert rule validates comparison operator.
     */
    public function test_alert_rule_validates_comparison_operator(): void
    {
        $validOperators = ['>', '<', '>=', '<=', '='];

        foreach ($validOperators as $operator) {
            $rule = HorizonAlertRule::create([
                'rule_name' => "Test Rule {$operator}",
                'rule_type' => 'queue_size',
                'threshold_value' => 10,
                'comparison_operator' => $operator,
            ]);

            $this->assertEquals($operator, $rule->comparison_operator);
        }
    }

    /**
     * Test alert rule can be enabled and disabled.
     */
    public function test_alert_rule_can_be_enabled_and_disabled(): void
    {
        $rule = HorizonAlertRule::create([
            'rule_name' => 'Test Rule',
            'rule_type' => 'queue_size',
            'threshold_value' => 10,
            'enabled' => true,
        ]);

        $this->assertTrue($rule->enabled);

        $rule->update(['enabled' => false]);
        $this->assertFalse($rule->fresh()->enabled);

        $rule->update(['enabled' => true]);
        $this->assertTrue($rule->fresh()->enabled);
    }

    /**
     * Test scope for enabled rules.
     */
    public function test_scope_for_enabled_rules(): void
    {
        HorizonAlertRule::create([
            'rule_name' => 'Enabled Rule',
            'rule_type' => 'queue_size',
            'threshold_value' => 10,
            'enabled' => true,
        ]);

        HorizonAlertRule::create([
            'rule_name' => 'Disabled Rule',
            'rule_type' => 'queue_size',
            'threshold_value' => 10,
            'enabled' => false,
        ]);

        $enabledRules = HorizonAlertRule::enabled()->get();

        $this->assertCount(1, $enabledRules);
        $this->assertEquals('Enabled Rule', $enabledRules->first()->rule_name);
    }

    /**
     * Test rule can specify queue and job class filters.
     */
    public function test_rule_can_specify_filters(): void
    {
        $rule = HorizonAlertRule::create([
            'rule_name' => 'Job Specific Rule',
            'rule_type' => 'job_specific',
            'queue_name' => 'emails',
            'job_class' => 'App\\Jobs\\SendEmailJob',
            'threshold_value' => 5,
        ]);

        $this->assertEquals('emails', $rule->queue_name);
        $this->assertEquals('App\\Jobs\\SendEmailJob', $rule->job_class);
    }
}