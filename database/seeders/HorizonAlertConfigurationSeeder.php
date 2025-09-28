<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HorizonAlertConfigurationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Insert default alert rules
        $alertRules = [
            [
                'rule_name' => 'High Queue Backlog',
                'rule_type' => 'queue_size',
                'threshold_value' => 100,
                'comparison_operator' => '>',
                'time_window_minutes' => 5,
                'alert_email' => 'admin@example.com',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_name' => 'Critical Queue Backlog',
                'rule_type' => 'queue_size',
                'threshold_value' => 500,
                'comparison_operator' => '>',
                'time_window_minutes' => 2,
                'alert_email' => 'admin@example.com',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_name' => 'High Failure Rate',
                'rule_type' => 'failure_rate',
                'threshold_value' => 10,
                'comparison_operator' => '>',
                'time_window_minutes' => 10,
                'alert_email' => 'admin@example.com',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_name' => 'Slow Email Processing',
                'rule_type' => 'processing_time',
                'threshold_value' => 30,
                'comparison_operator' => '>',
                'time_window_minutes' => 5,
                'alert_email' => 'admin@example.com',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'rule_name' => 'Email Campaign Failures',
                'rule_type' => 'job_specific',
                'job_class' => 'App\\Jobs\\Emails\\AttendanceBasedEmailJob',
                'threshold_value' => 5,
                'comparison_operator' => '>',
                'time_window_minutes' => 15,
                'alert_email' => 'admin@example.com',
                'enabled' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($alertRules as $rule) {
            DB::table('horizon_alert_rules')->updateOrInsert(
                ['rule_name' => $rule['rule_name']],
                $rule
            );
        }

        // Insert default configuration settings
        $configurations = [
            [
                'config_key' => 'max_processes',
                'config_value' => json_encode(10),
                'description' => 'Maximum number of queue worker processes',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'balance_max_shift',
                'config_value' => json_encode(1),
                'description' => 'Maximum shift for auto-balancing',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'balance_cooldown',
                'config_value' => json_encode(3),
                'description' => 'Cooldown period for auto-balancing',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'memory_limit',
                'config_value' => json_encode(128),
                'description' => 'Memory limit in MB per worker',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'trim_recent',
                'config_value' => json_encode(60),
                'description' => 'Minutes to keep recent job records',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'trim_failed',
                'config_value' => json_encode(10080),
                'description' => 'Minutes to keep failed job records (7 days)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'config_key' => 'trim_monitored',
                'config_value' => json_encode(10080),
                'description' => 'Minutes to keep monitored job records (7 days)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($configurations as $config) {
            DB::table('horizon_configuration')->updateOrInsert(
                ['config_key' => $config['config_key']],
                $config
            );
        }
    }
}