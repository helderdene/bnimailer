<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\EmailJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixEmailJobsCount extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'emails:fix-count';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix email jobs count by removing duplicate post-event emails';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to fix email jobs count...');

        DB::beginTransaction();

        try {
            // Get all clients
            $clients = Client::with('emailJobs')->get();
            $totalFixed = 0;

            foreach ($clients as $client) {
                $emailJobs = $client->emailJobs;

                // Check if client has both success and no_show emails
                $successEmail = $emailJobs->where('email_type', 'success')->first();
                $noShowEmail = $emailJobs->where('email_type', 'no_show')->first();

                if ($successEmail && $noShowEmail) {
                    // Keep only the success email, delete the no_show email
                    // The actual email type will be determined based on attendance when sent
                    $noShowEmail->delete();

                    $totalFixed++;
                    $this->line("Fixed emails for client: {$client->name} ({$client->email})");
                }
            }

            DB::commit();

            $this->info("Successfully fixed {$totalFixed} clients!");
            $this->info("Each participant should now have 4 pending emails instead of 5.");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Failed to fix email jobs: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}