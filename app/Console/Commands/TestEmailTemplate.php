<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Mail\ReminderEmail;
use App\Models\Client;
use App\Models\Event;

class TestEmailTemplate extends Command
{
    protected $signature = 'email:test-template';
    protected $description = 'Test email template with BNI Eagles logo';

    public function handle()
    {
        // Create test data
        $client = new Client([
            'name' => 'John Doe',
            'email' => 'john@example.com'
        ]);

        $event = new Event([
            'name' => 'BNI Eagles Weekly Meeting',
            'event_date' => now()->addDays(5)->format('Y-m-d'),
            'event_time' => '10:00:00',
            'meeting_link' => 'https://zoom.us/j/123456789'
        ]);

        // Create email instance
        $mailable = new ReminderEmail($client, $event, '5-day');

        // Render the email
        $html = $mailable->render();

        // Save to file for preview
        $filename = storage_path('app/email-preview.html');
        file_put_contents($filename, $html);

        $this->info('Email template rendered successfully!');
        $this->info("Preview saved to: {$filename}");
        $this->info("You can open this file in a browser to see the email with the BNI Eagles logo.");

        // Also output the HTML if needed
        if ($this->confirm('Would you like to see the HTML output?', false)) {
            $this->line($html);
        }

        return 0;
    }
}