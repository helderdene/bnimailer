<?php

namespace App\Console\Commands;

use App\Services\EmailCampaignService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessEmailCampaigns extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:process-campaigns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process due email campaigns and send scheduled emails';

    /**
     * Execute the console command.
     */
    public function handle(EmailCampaignService $campaignService): int
    {
        $this->info('Processing due email campaigns...');

        try {
            $processed = $campaignService->processDueCampaigns();

            if ($processed > 0) {
                $this->info("Successfully processed {$processed} campaigns.");
                Log::info("Processed {$processed} email campaigns via scheduled command");
            } else {
                $this->info('No due campaigns to process.');
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error processing campaigns: {$e->getMessage()}");
            Log::error("Error in email campaign processing: {$e->getMessage()}", [
                'exception' => $e,
            ]);

            return Command::FAILURE;
        }
    }
}
