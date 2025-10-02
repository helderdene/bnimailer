<?php

namespace Database\Factories;

use App\Models\EmailJobTag;
use Illuminate\Database\Eloquent\Factories\Factory;

class EmailJobTagFactory extends Factory
{
    protected $model = EmailJobTag::class;

    public function definition(): array
    {
        return [
            'job_id' => $this->faker->uuid(),
            'job_class' => $this->faker->randomElement([
                'App\\Jobs\\Emails\\ReminderEmailJob',
                'App\\Jobs\\Emails\\AttendanceBasedEmailJob',
                'App\\Jobs\\Emails\\FollowUpEmailJob',
            ]),
            'tag' => $this->faker->randomElement(['reminder', 'follow_up', 'attendance', 'thank_you', 'missed']),
            'campaign_id' => $this->faker->optional()->numberBetween(1, 10),
            'created_at' => $this->faker->dateTimeBetween('-30 days', 'now'),
            'processed_at' => $this->faker->optional(0.8)->dateTimeBetween('-30 days', 'now'),
            'failed_at' => null,
            'failure_reason' => null,
        ];
    }

    /**
     * Indicate that the job has failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'failed_at' => $this->faker->dateTimeBetween($attributes['created_at'] ?? '-30 days', 'now'),
            'failure_reason' => $this->faker->randomElement([
                'Connection timeout',
                'Invalid recipient email',
                'SMTP server error',
                'Template not found',
                'Rate limit exceeded',
            ]),
            'processed_at' => null,
        ]);
    }

    /**
     * Indicate that the job is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'processed_at' => null,
            'failed_at' => null,
        ]);
    }
}