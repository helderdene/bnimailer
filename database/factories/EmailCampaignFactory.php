<?php

namespace Database\Factories;

use App\Models\EmailCampaign;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmailCampaign>
 */
class EmailCampaignFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EmailCampaign::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'campaign_type' => $this->faker->randomElement(EmailCampaign::VALID_TYPES),
            'status' => 'scheduled',
            'scheduled_at' => Carbon::now()->addDays($this->faker->numberBetween(1, 10)),
            'processed_at' => null,
            'error_message' => null,
        ];
    }

    /**
     * Indicate that the campaign is processing.
     */
    public function processing(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'processing',
                'processed_at' => Carbon::now(),
            ];
        });
    }

    /**
     * Indicate that the campaign is completed.
     */
    public function completed(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed',
                'scheduled_at' => Carbon::now()->subDays(2),
                'processed_at' => Carbon::now()->subDay(),
            ];
        });
    }

    /**
     * Indicate that the campaign has failed.
     */
    public function failed(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed',
                'processed_at' => Carbon::now(),
                'error_message' => 'Queue connection failed',
            ];
        });
    }

    /**
     * Indicate that the campaign is cancelled.
     */
    public function cancelled(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'cancelled',
            ];
        });
    }

    /**
     * Indicate that the campaign is due (scheduled in the past).
     */
    public function due(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'scheduled',
                'scheduled_at' => Carbon::now()->subHours(2),
            ];
        });
    }
}