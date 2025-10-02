<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'event_id' => Event::factory(),
            'registration_date' => now(),
            'attendance_status' => 'pending',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the client attended the event.
     */
    public function attended(): static
    {
        return $this->state(fn (array $attributes) => [
            'attendance_status' => 'attended',
        ]);
    }

    /**
     * Indicate that the client did not attend the event.
     */
    public function didNotAttend(): static
    {
        return $this->state(fn (array $attributes) => [
            'attendance_status' => 'did_not_attend',
        ]);
    }
}
