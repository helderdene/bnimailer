<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestEmailConfig extends Command
{
    protected $signature = 'email:test-config {email? : The email address to send test to}';
    protected $description = 'Test current email configuration';

    public function handle()
    {
        $recipient = $this->argument('email') ?? 'test@example.com';

        $this->info('Testing email configuration...');
        $this->newLine();

        // Display current configuration
        $this->table(
            ['Configuration', 'Value'],
            [
                ['Mailer', config('mail.default')],
                ['Host', config('mail.mailers.smtp.host') ?? 'N/A'],
                ['Port', config('mail.mailers.smtp.port') ?? 'N/A'],
                ['From Address', config('mail.from.address')],
                ['From Name', config('mail.from.name')],
                ['Encryption', config('mail.mailers.smtp.encryption') ?? 'none'],
            ]
        );

        $this->newLine();

        if ($this->confirm("Send test email to {$recipient}?", true)) {
            try {
                Mail::raw('This is a test email from BNI Eagles system. If you received this, your email configuration is working correctly!', function ($message) use ($recipient) {
                    $message->to($recipient)
                            ->subject('BNI Eagles - Email Configuration Test - ' . now()->format('Y-m-d H:i:s'));
                });

                $this->info("✅ Test email sent successfully to {$recipient}!");
                $this->info("Check your inbox (and spam folder) for the test email.");
            } catch (\Exception $e) {
                $this->error("❌ Failed to send test email!");
                $this->error("Error: " . $e->getMessage());
                $this->newLine();

                // Provide helpful debugging info
                $this->warn("Troubleshooting tips:");

                if (str_contains($e->getMessage(), 'Connection could not be established')) {
                    $this->line("• Check your MAIL_HOST and MAIL_PORT settings");
                    $this->line("• Ensure your firewall allows outbound connections on port " . config('mail.mailers.smtp.port'));
                }

                if (str_contains($e->getMessage(), 'authentication')) {
                    $this->line("• Verify your MAIL_USERNAME and MAIL_PASSWORD");
                    $this->line("• For Gmail, use App Specific Password, not regular password");
                }

                if (str_contains($e->getMessage(), 'SSL')) {
                    $this->line("• Try changing MAIL_ENCRYPTION between tls, ssl, or null");
                }
            }
        }

        return 0;
    }
}