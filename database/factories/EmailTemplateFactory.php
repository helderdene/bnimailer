<?php

namespace Database\Factories;

use App\Models\EmailTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmailTemplate>
 */
class EmailTemplateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $types = array_keys(EmailTemplate::TYPES);

        return [
            'name' => fake()->sentence(3),
            'slug' => fake()->unique()->slug(),
            'type' => fake()->randomElement($types),
            'subject' => 'Event: {{event_title}} - ' . fake()->sentence(),
            'body' => '<p>Hello {{participant_name}},</p><p>' . fake()->paragraph() . '</p><p>Event: {{event_title}}</p><p>Date: {{event_date}}</p>',
            'variables' => ['participant_name', 'event_title', 'event_date'],
            'is_active' => true,
            'is_default' => false,
        ];
    }

    /**
     * Indicate that the template is a default template.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_default' => true,
        ]);
    }

    /**
     * Indicate that the template is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Create a welcome email template.
     */
    public function welcome(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'reminder_5_days',
            'subject' => 'Welcome to {{event_title}}',
            'body' => '<p>Hello {{participant_name}},</p><p>Welcome to {{event_title}}!</p>',
            'variables' => ['participant_name', 'event_title'],
        ]);
    }

    /**
     * Create a reminder email template.
     */
    public function reminder(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'reminder_1_day',
            'subject' => 'Reminder: {{event_title}} is tomorrow',
            'body' => '<p>Hi {{participant_name}},</p><p>Just a reminder that {{event_title}} is tomorrow at {{event_time}}.</p>',
            'variables' => ['participant_name', 'event_title', 'event_time'],
        ]);
    }
}