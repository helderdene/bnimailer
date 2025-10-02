<?php

namespace Database\Seeders;

use App\Models\EmailTemplateDefault;
use Illuminate\Database\Seeder;

class EmailTemplateDefaultsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Event Reminder - 5 Days Before',
                'subject' => 'Event Reminder: {{event_name}}',
                'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    <h1 style="color: #1a1a1a; font-size: 24px; margin-bottom: 20px; font-weight: 600;">Event Reminder: {{event_name}}</h1>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 20px;">Hello {{participant_name}},</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">This is a friendly reminder that you\'re registered for our upcoming event in <strong style="color: #2563eb;">5 days</strong>!</p>

    <div style="background-color: #f7fafc; border-left: 4px solid #2563eb; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
        <h2 style="color: #1a1a1a; font-size: 18px; margin-top: 0; margin-bottom: 15px; font-weight: 600;">Event Details</h2>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Event:</strong> {{event_name}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Date:</strong> {{event_date}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Time:</strong> {{event_time}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Format:</strong> Online Meeting</p>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{meeting_link}}" style="display: inline-block; background-color: #1e293b; color: white; padding: 12px 32px; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 15px;">Join Meeting</a>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">What to Expect</h3>
        <ul style="color: #4a5568; line-height: 1.8; padding-left: 20px;">
            <li>Interactive discussion and Q&A session</li>
            <li>Valuable insights and practical takeaways</li>
            <li>Networking opportunities with other participants</li>
        </ul>
    </div>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 15px;">We recommend saving the meeting link and adding this event to your calendar to ensure you don\'t miss it.</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">If you can no longer attend, please let us know so we can offer your spot to someone on the waiting list.</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 8px;">Looking forward to seeing you soon!</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 30px;">Best regards,<br>BNI</p>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 30px;">
        <p style="color: #718096; font-size: 13px; line-height: 1.5;">If you\'re having trouble clicking the "Join Meeting" button, copy and paste the URL below into your web browser: <a href="{{meeting_link}}" style="color: #2563eb; text-decoration: none;">{{meeting_link}}</a></p>
    </div>
</div>',
                'type' => EmailTemplateDefault::TYPE_REMINDER_5_DAYS,
                'variables' => json_encode([
                    'participant_name',
                    'event_name',
                    'event_date',
                    'event_time',
                    'timezone',
                    'meeting_link'
                ]),
                'description' => 'Sent automatically 5 days before the scheduled event'
            ],
            [
                'name' => 'Event Reminder - 1 Day Before',
                'subject' => 'Tomorrow: {{event_name}} at {{event_time}}',
                'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    <h1 style="color: #1a1a1a; font-size: 24px; margin-bottom: 20px; font-weight: 600;">⏰ Event Tomorrow: {{event_name}}</h1>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 20px;">Hi {{participant_name}},</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">Just a quick reminder that <strong>{{event_name}}</strong> is <span style="background-color: #fef3c7; padding: 2px 6px; border-radius: 3px; font-weight: 600; color: #92400e;">tomorrow</span>!</p>

    <div style="background-color: #fffbeb; border-left: 4px solid #f59e0b; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
        <h2 style="color: #1a1a1a; font-size: 18px; margin-top: 0; margin-bottom: 15px; font-weight: 600;">Event Details</h2>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Event:</strong> {{event_name}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Date:</strong> {{event_date}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Time:</strong> {{event_time}}</p>
        <p style="margin: 8px 0; color: #4a5568;"><strong>Format:</strong> Online Meeting</p>
    </div>

    <div style="text-align: center; margin: 30px 0;">
        <a href="{{meeting_link}}" style="display: inline-block; background-color: #059669; color: white; padding: 12px 32px; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 15px;">Join Meeting Tomorrow</a>
    </div>

    <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; padding: 16px; border-radius: 6px; margin-bottom: 25px;">
        <p style="margin: 0; color: #166534; font-weight: 500; font-size: 14px;">💡 Pro Tip: Test your audio and video before the meeting starts to ensure everything works smoothly!</p>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">Quick Checklist</h3>
        <ul style="color: #4a5568; line-height: 1.8; padding-left: 20px;">
            <li>Add the event to your calendar</li>
            <li>Test your camera and microphone</li>
            <li>Have a pen and paper ready for notes</li>
            <li>Join 5 minutes early to settle in</li>
        </ul>
    </div>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">We\'re excited to see you tomorrow! If you have any questions before the event, don\'t hesitate to reach out.</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 8px;">See you there!</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 30px;">Best regards,<br>BNI</p>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 30px;">
        <p style="color: #718096; font-size: 13px; line-height: 1.5;">If you\'re having trouble clicking the "Join Meeting Tomorrow" button, copy and paste the URL below into your web browser: <a href="{{meeting_link}}" style="color: #2563eb; text-decoration: none;">{{meeting_link}}</a></p>
    </div>
</div>',
                'type' => EmailTemplateDefault::TYPE_REMINDER_1_DAY,
                'variables' => json_encode([
                    'participant_name',
                    'event_name',
                    'event_date',
                    'event_time',
                    'timezone',
                    'meeting_link'
                ]),
                'description' => 'Sent automatically 1 day before the scheduled event'
            ],
            [
                'name' => 'Thank You - Attended Event',
                'subject' => 'Thank you for attending {{event_name}}',
                'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    <h1 style="color: #1a1a1a; font-size: 24px; margin-bottom: 20px; font-weight: 600;">Thank You for Attending! 🎉</h1>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 20px;">Dear {{participant_name}},</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">Thank you for attending <strong>{{event_name}}</strong>. We hope you found the session valuable and informative!</p>

    <div style="background-color: #d1fae5; border-left: 4px solid #10b981; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
        <h2 style="color: #065f46; font-size: 18px; margin-top: 0; margin-bottom: 10px; font-weight: 600;">We Value Your Feedback</h2>
        <p style="margin: 0; color: #047857; line-height: 1.6;">Your participation and engagement made this event a success. If you have any questions, feedback, or suggestions for future events, we\'d love to hear from you!</p>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">Key Takeaways</h3>
        <ul style="color: #4a5568; line-height: 1.8; padding-left: 20px;">
            <li>Practical insights you can apply immediately</li>
            <li>Connections with like-minded professionals</li>
            <li>Resources and materials shared during the session</li>
        </ul>
    </div>

    <div style="background-color: #eff6ff; border: 1px solid #bfdbfe; padding: 16px; border-radius: 6px; margin-bottom: 25px;">
        <p style="margin: 0; color: #1e40af; font-weight: 500; font-size: 14px;">📅 Stay Connected: Keep an eye out for announcements about our upcoming events!</p>
    </div>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">We look forward to seeing you at our next event. Your continued participation helps us build a stronger, more vibrant community.</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 8px;">Thank you once again!</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 30px;">Best regards,<br>BNI</p>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 30px;">
        <p style="color: #718096; font-size: 13px; line-height: 1.5; margin: 0;">Questions or feedback? Reply to this email - we\'d love to hear from you!</p>
    </div>
</div>',
                'type' => EmailTemplateDefault::TYPE_ATTENDANCE_YES,
                'variables' => json_encode([
                    'participant_name',
                    'event_name'
                ]),
                'description' => 'Sent to participants who attended the event'
            ],
            [
                'name' => 'We Missed You',
                'subject' => 'We missed you at {{event_name}}',
                'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    <h1 style="color: #1a1a1a; font-size: 24px; margin-bottom: 20px; font-weight: 600;">We Missed You!</h1>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 20px;">Hi {{participant_name}},</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">We noticed you weren\'t able to attend <strong>{{event_name}}</strong>. We understand that schedules can be challenging, and we genuinely missed having you with us.</p>

    <div style="background-color: #fef2f2; border-left: 4px solid #ef4444; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
        <h2 style="color: #991b1b; font-size: 18px; margin-top: 0; margin-bottom: 10px; font-weight: 600;">Don\'t Worry - We\'ve Got You Covered</h2>
        <p style="margin: 0; color: #7f1d1d; line-height: 1.6;">If you\'d like to catch up on what was discussed, get access to materials shared during the event, or have any questions, please don\'t hesitate to reach out to us.</p>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">What You Missed</h3>
        <ul style="color: #4a5568; line-height: 1.8; padding-left: 20px;">
            <li>Engaging discussions on key topics</li>
            <li>Practical insights and actionable takeaways</li>
            <li>Networking with community members</li>
        </ul>
    </div>

    <div style="background-color: #f0f9ff; border: 1px solid #bae6fd; padding: 16px; border-radius: 6px; margin-bottom: 25px; text-align: center;">
        <p style="margin: 0; color: #075985; font-weight: 500; font-size: 14px;">📅 Next Event Coming Soon - We\'d love to see you there!</p>
    </div>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">We hope to see you at our next event. Your participation is valuable to our community, and we\'d love to have you join us!</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 8px;">Stay connected,</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 30px;">Best regards,<br>BNI</p>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 30px;">
        <p style="color: #718096; font-size: 13px; line-height: 1.5; margin: 0;">Questions or need event materials? Reply to this email and we\'ll be happy to help!</p>
    </div>
</div>',
                'type' => EmailTemplateDefault::TYPE_ATTENDANCE_NO,
                'variables' => json_encode([
                    'participant_name',
                    'event_name'
                ]),
                'description' => 'Sent to participants who did not attend the event'
            ],
            [
                'name' => 'Follow-up - Day After Event',
                'subject' => 'Follow-up: {{event_name}}',
                'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; color: #333;">
    <h1 style="color: #1a1a1a; font-size: 24px; margin-bottom: 20px; font-weight: 600;">Event Follow-up</h1>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 20px;">Hello {{participant_name}},</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">We hope you enjoyed <strong>{{event_name}}</strong> and found it valuable!</p>

    <div style="background-color: #eff6ff; border-left: 4px solid #3b82f6; padding: 20px; margin-bottom: 25px; border-radius: 4px;">
        <h2 style="color: #1e3a8a; font-size: 18px; margin-top: 0; margin-bottom: 10px; font-weight: 600;">Thank You for Being Part of Our Community</h2>
        <p style="margin: 0; color: #1e40af; line-height: 1.6;">Your participation makes our events successful and helps us build a stronger, more engaged community. We truly appreciate you being here!</p>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">We\'d Love Your Input</h3>
        <p style="color: #4a5568; line-height: 1.6; margin-bottom: 10px;">Your feedback helps us improve. We\'d appreciate hearing your thoughts on:</p>
        <ul style="color: #4a5568; line-height: 1.8; padding-left: 20px;">
            <li>What did you find most valuable?</li>
            <li>Topics you\'d like to see in future events</li>
            <li>Any suggestions for improvement</li>
        </ul>
    </div>

    <div style="background-color: #fef3c7; border: 1px solid #fcd34d; padding: 16px; border-radius: 6px; margin-bottom: 25px; text-align: center;">
        <p style="margin: 0; color: #92400e; font-weight: 500; font-size: 14px;">🌟 Stay tuned for announcements about our upcoming events!</p>
    </div>

    <div style="margin-bottom: 25px;">
        <h3 style="color: #1a1a1a; font-size: 16px; margin-bottom: 12px; font-weight: 600;">Stay Connected</h3>
        <p style="color: #4a5568; line-height: 1.6;">Don\'t miss out on future opportunities to learn, grow, and connect with our community. Keep an eye on your inbox for event announcements and exclusive content.</p>
    </div>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 25px;">If you have any questions or just want to share your thoughts, feel free to reply to this email. We\'re always here to help!</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 8px;">Looking forward to connecting again soon,</p>

    <p style="color: #4a5568; line-height: 1.6; margin-bottom: 30px;">Best regards,<br>BNI</p>

    <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 30px;">
        <p style="color: #718096; font-size: 13px; line-height: 1.5; margin: 0;">Have feedback or suggestions? Reply to this email - we read every response!</p>
    </div>
</div>',
                'type' => EmailTemplateDefault::TYPE_FOLLOW_UP,
                'variables' => json_encode([
                    'participant_name',
                    'event_name'
                ]),
                'description' => 'General follow-up sent 1 day after the event'
            ]
        ];

        foreach ($templates as $template) {
            EmailTemplateDefault::updateOrCreate(
                ['type' => $template['type']],
                $template
            );
        }

        $this->command->info('Default email templates have been seeded successfully.');
    }
}