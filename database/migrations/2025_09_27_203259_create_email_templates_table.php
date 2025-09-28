<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('type', [
                'reminder_5_days',
                'reminder_1_day',
                'follow_up_attended',
                'follow_up_not_attended',
                'follow_up_1_day',
                'event_cancelled',
                'event_modified'
            ]);
            $table->string('subject', 500);
            $table->text('body');
            $table->json('variables')->nullable()->comment('Available template variables');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false)->comment('System default template');
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Indexes
            $table->index('type');
            $table->index('slug');
            $table->index('is_active');
            $table->index(['type', 'is_active']);
            $table->unique(['type', 'is_default']); // Only one default per type
        });

        // Insert default templates
        $this->createDefaultTemplates();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }

    /**
     * Create default email templates.
     */
    private function createDefaultTemplates(): void
    {
        $defaultTemplates = [
            [
                'name' => 'Welcome Email (5 days before)',
                'slug' => 'default-welcome-5-days',
                'type' => 'reminder_5_days',
                'subject' => 'You\'re registered for {{event_title}}',
                'body' => '<p>Hello {{participant_name}},</p>
                    <p>Thank you for registering for <strong>{{event_title}}</strong>!</p>
                    <p><strong>Event Details:</strong></p>
                    <ul>
                        <li>Date: {{event_date}}</li>
                        <li>Time: {{event_time}} {{timezone}}</li>
                        <li>Meeting Link: <a href="{{meeting_link}}">Join Meeting</a></li>
                    </ul>
                    <p>We look forward to seeing you!</p>',
                'variables' => json_encode(['participant_name', 'event_title', 'event_date', 'event_time', 'timezone', 'meeting_link']),
                'is_default' => true,
            ],
            [
                'name' => 'Reminder Email (1 day before)',
                'slug' => 'default-reminder-1-day',
                'type' => 'reminder_1_day',
                'subject' => 'Reminder: {{event_title}} is tomorrow',
                'body' => '<p>Hi {{participant_name}},</p>
                    <p>This is a reminder that <strong>{{event_title}}</strong> is tomorrow!</p>
                    <p><strong>When:</strong> {{event_date}} at {{event_time}} {{timezone}}</p>
                    <p><strong>Where:</strong> <a href="{{meeting_link}}">Join Online Meeting</a></p>
                    <p>See you there!</p>',
                'variables' => json_encode(['participant_name', 'event_title', 'event_date', 'event_time', 'timezone', 'meeting_link']),
                'is_default' => true,
            ],
            [
                'name' => 'Follow-up Email (Attended)',
                'slug' => 'default-follow-up-attended',
                'type' => 'follow_up_attended',
                'subject' => 'Thank you for attending {{event_title}}',
                'body' => '<p>Dear {{participant_name}},</p>
                    <p>Thank you for attending <strong>{{event_title}}</strong>!</p>
                    <p>We hope you found the session valuable. If you have any questions or feedback, please don\'t hesitate to reach out.</p>
                    <p>Looking forward to seeing you at our next event!</p>',
                'variables' => json_encode(['participant_name', 'event_title']),
                'is_default' => true,
            ],
            [
                'name' => 'Follow-up Email (Not Attended)',
                'slug' => 'default-follow-up-not-attended',
                'type' => 'follow_up_not_attended',
                'subject' => 'We missed you at {{event_title}}',
                'body' => '<p>Hi {{participant_name}},</p>
                    <p>We missed you at <strong>{{event_title}}</strong>.</p>
                    <p>If you couldn\'t make it this time, we hope to see you at our next event. If you need any information about what was discussed, please feel free to reach out.</p>
                    <p>Take care!</p>',
                'variables' => json_encode(['participant_name', 'event_title']),
                'is_default' => true,
            ],
            [
                'name' => 'Follow-up Email (1 day after)',
                'slug' => 'default-follow-up-1-day',
                'type' => 'follow_up_1_day',
                'subject' => 'Follow-up: {{event_title}}',
                'body' => '<p>Hello {{participant_name}},</p>
                    <p>We hope you enjoyed <strong>{{event_title}}</strong>!</p>
                    <p>If you have any questions or would like to discuss anything further, please don\'t hesitate to contact us.</p>
                    <p>Thank you for your participation!</p>',
                'variables' => json_encode(['participant_name', 'event_title']),
                'is_default' => true,
            ],
            [
                'name' => 'Event Cancelled',
                'slug' => 'default-event-cancelled',
                'type' => 'event_cancelled',
                'subject' => 'Cancellation Notice: {{event_title}}',
                'body' => '<p>Dear {{participant_name}},</p>
                    <p>We regret to inform you that <strong>{{event_title}}</strong> scheduled for {{event_date}} has been cancelled.</p>
                    <p><strong>Reason:</strong> {{cancellation_reason}}</p>
                    <p>We apologize for any inconvenience this may cause. We will notify you if the event is rescheduled.</p>
                    <p>Thank you for your understanding.</p>',
                'variables' => json_encode(['participant_name', 'event_title', 'event_date', 'cancellation_reason']),
                'is_default' => true,
            ],
            [
                'name' => 'Event Modified',
                'slug' => 'default-event-modified',
                'type' => 'event_modified',
                'subject' => 'Update: Changes to {{event_title}}',
                'body' => '<p>Hi {{participant_name}},</p>
                    <p>There have been changes to <strong>{{event_title}}</strong>.</p>
                    <p><strong>Updated Details:</strong></p>
                    <ul>
                        <li>Date: {{event_date}}</li>
                        <li>Time: {{event_time}} {{timezone}}</li>
                        <li>Meeting Link: <a href="{{meeting_link}}">Join Meeting</a></li>
                    </ul>
                    <p>Please update your calendar accordingly. We look forward to seeing you!</p>',
                'variables' => json_encode(['participant_name', 'event_title', 'event_date', 'event_time', 'timezone', 'meeting_link']),
                'is_default' => true,
            ],
        ];

        foreach ($defaultTemplates as $template) {
            DB::table('email_templates')->insert(array_merge($template, [
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
};