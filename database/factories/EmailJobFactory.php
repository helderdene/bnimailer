<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Client;
use App\Models\EmailJob;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmailJob>
 */
class EmailJobFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $client = Client::factory()->create();

        return [
            'event_id' => $client->event_id,
            'client_id' => $client->id,
            'email_type' => fake()->randomElement(EmailJob::EMAIL_TYPES),
            'scheduled_date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'status' => 'pending',
            'recipient_email' => $client->email,
            'subject' => fake()->sentence(),
            'sent_at' => null,
            'error_message' => null,
            'attempts' => 0,
            'metadata' => null,
        ];
    }

    /**
     * Indicate that the email job has been sent.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Indicate that the email job has failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'failed',
            'error_message' => fake()->sentence(),
            'attempts' => fake()->numberBetween(1, 3),
        ]);
    }

    /**
     * Indicate that the email job has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    /**
     * Set the email type.
     */
    public function ofType(string $type): static
    {
        return $this->state(fn (array $attributes) => [
            'email_type' => $type,
        ]);
    }

    /**
     * Set email job as due (scheduled for today or past).
     */
    public function due(): static
    {
        return $this->state(fn (array $attributes) => [
            'scheduled_date' => fake()->dateTimeBetween('-7 days', 'now')->format('Y-m-d'),
        ]);
    }
}