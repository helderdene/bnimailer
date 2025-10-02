<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Event>
 */
class EventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Generate a future date (any day of the week)
        $date = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'user_id' => \App\Models\User::factory(),
            'name' => 'Weekly Team Meeting - '.fake()->company(),
            'event_date' => $date->format('Y-m-d'),
            'event_time' => fake()->randomElement(['09:00:00', '14:00:00', '16:00:00']),
            'timezone' => fake()->randomElement(['Asia/Manila', 'Asia/Singapore', 'Asia/Tokyo', 'Asia/Shanghai']),
            'meeting_link' => 'https://zoom.us/j/'.fake()->numerify('#########'),
            'description' => fake()->paragraph(),
            'status' => 'active',
            'attendance_updated' => false,
            'attendance_updated_at' => null,
            'max_participants' => fake()->optional()->numberBetween(10, 100),
            'recurrence_pattern' => 'none',
            'recurrence_end_date' => null,
            'parent_event_id' => null,
            'cancellation_reason' => null,
        ];
    }

    /**
     * Indicate that the event is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    /**
     * Indicate that the event is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
            'attendance_updated' => true,
            'attendance_updated_at' => now(),
            'event_date' => now()->subDays(2)->format('Y-m-d'),
        ]);
    }

    /**
     * Indicate that the event has attendance updated.
     */
    public function withAttendanceUpdated(): static
    {
        return $this->state(fn (array $attributes) => [
            'attendance_updated' => true,
            'attendance_updated_at' => now(),
        ]);
    }
}
