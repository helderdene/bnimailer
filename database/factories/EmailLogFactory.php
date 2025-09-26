<?php

namespace Database\Factories;

use App\Models\EmailLog;
use App\Models\EmailCampaign;
use App\Models\Client;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmailLog>
 */
class EmailLogFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = EmailLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $emailTypes = [
            'reminder_5day',
            'reminder_1day',
            'attendance_thank_you',
            'attendance_missed',
            'follow_up',
        ];

        $emailType = $this->faker->randomElement($emailTypes);

        return [
            'campaign_id' => EmailCampaign::factory(),
            'client_id' => Client::factory(),
            'event_id' => Event::factory(),
            'email_type' => $emailType,
            'recipient_email' => $this->faker->email(),
            'subject' => $this->generateSubject($emailType),
            'status' => 'pending',
            'sent_at' => null,
            'failed_at' => null,
            'error_message' => null,
            'metadata' => null,
        ];
    }

    /**
     * Generate a subject based on email type.
     */
    private function generateSubject(string $type): string
    {
        return match ($type) {
            'reminder_5day' => 'Reminder: Event in 5 Days',
            'reminder_1day' => 'Reminder: Event Tomorrow',
            'attendance_thank_you' => 'Thank You for Attending',
            'attendance_missed' => 'We Missed You',
            'follow_up' => 'Follow-up from Recent Event',
            default => 'Event Update',
        };
    }

    /**
     * Indicate that the email has been sent.
     */
    public function sent(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'sent',
                'sent_at' => Carbon::now()->subMinutes($this->faker->numberBetween(1, 60)),
            ];
        });
    }

    /**
     * Indicate that the email has failed.
     */
    public function failed(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'failed',
                'failed_at' => Carbon::now(),
                'error_message' => $this->faker->randomElement([
                    'SMTP connection refused',
                    'Invalid recipient email',
                    'Mailbox full',
                    'Timeout during send',
                ]),
            ];
        });
    }

    /**
     * Indicate that the email has bounced.
     */
    public function bounced(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'bounced',
                'sent_at' => Carbon::now()->subHours(2),
                'error_message' => $this->faker->randomElement([
                    'Mailbox does not exist',
                    'Email address invalid',
                    'Domain not found',
                ]),
            ];
        });
    }

    /**
     * Indicate that the email has been cancelled.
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
     * Indicate that the email has metadata.
     */
    public function withMetadata(): Factory
    {
        return $this->state(function (array $attributes) {
            return [
                'metadata' => [
                    'message_id' => 'msg_' . $this->faker->uuid(),
                    'provider' => $this->faker->randomElement(['sendgrid', 'mailgun', 'ses']),
                    'retry_count' => 0,
                    'template_version' => 'v1',
                ],
            ];
        });
    }
}