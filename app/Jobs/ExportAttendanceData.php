<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\AttendanceExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ExportAttendanceData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutes

    public User $user;
    public string $format;
    public string $type;
    public string $startDate;
    public string $endDate;
    public ?int $eventId;
    public bool $includeParticipants;
    public string $jobId;

    /**
     * Create a new job instance.
     */
    public function __construct(
        User $user,
        string $format,
        string $type,
        string $startDate,
        string $endDate,
        ?int $eventId = null,
        bool $includeParticipants = false,
        string $jobId = ''
    ) {
        $this->user = $user;
        $this->format = $format;
        $this->type = $type;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->eventId = $eventId;
        $this->includeParticipants = $includeParticipants;
        $this->jobId = $jobId ?: uniqid('export_');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $exportService = app(AttendanceExportService::class);
            $filename = '';

            switch ($this->type) {
                case 'history':
                    if ($this->format === 'csv') {
                        $filename = $exportService->exportHistoryToCsv(
                            $this->startDate,
                            $this->endDate,
                            $this->includeParticipants,
                            $this->jobId
                        );
                    } else {
                        $filename = $exportService->exportHistoryToPdf(
                            $this->startDate,
                            $this->endDate,
                            $this->jobId
                        );
                    }
                    break;

                case 'analytics':
                    if ($this->format === 'csv') {
                        $filename = $exportService->exportAnalyticsToCsv(
                            $this->startDate,
                            $this->endDate,
                            $this->jobId
                        );
                    } else {
                        $filename = $exportService->exportAnalyticsToPdf(
                            $this->startDate,
                            $this->endDate,
                            $this->jobId
                        );
                    }
                    break;

                case 'participants':
                    if ($this->format === 'csv') {
                        $filename = $exportService->exportParticipantsCsv(
                            $this->eventId,
                            'all',
                            $this->jobId
                        );
                    } else {
                        $filename = $exportService->exportParticipantsPdf(
                            $this->eventId,
                            'all',
                            $this->jobId
                        );
                    }
                    break;
            }

            // Notify user that export is ready
            $this->notifyUser($filename);

            Log::info('Export completed', [
                'user_id' => $this->user->id,
                'type' => $this->type,
                'format' => $this->format,
                'filename' => $filename,
            ]);
        } catch (\Exception $e) {
            Log::error('Export failed', [
                'user_id' => $this->user->id,
                'type' => $this->type,
                'format' => $this->format,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Notify user that export is ready
     */
    protected function notifyUser(string $filename): void
    {
        // Implement notification based on your notification system
        // For now, we'll just store a notification record

        $this->user->notifications()->create([
            'type' => 'export_completed',
            'data' => [
                'message' => 'Your ' . strtoupper($this->format) . ' export is ready for download.',
                'filename' => $filename,
                'download_url' => route('attendance.export.download', ['file' => $filename]),
                'expires_at' => now()->addDay(),
            ],
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Export job failed', [
            'user_id' => $this->user->id,
            'type' => $this->type,
            'format' => $this->format,
            'error' => $exception->getMessage(),
        ]);

        // Notify user of failure
        $this->user->notifications()->create([
            'type' => 'export_failed',
            'data' => [
                'message' => 'Your ' . strtoupper($this->format) . ' export failed. Please try again.',
                'error' => $exception->getMessage(),
            ],
        ]);
    }
}