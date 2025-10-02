<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ClientBulkImportService
{
    protected array $errors = [];
    protected array $imported = [];
    protected array $skipped = [];

    /**
     * Import participants from CSV file
     */
    public function importFromCsv(Event $event, string $filePath): array
    {
        $this->reset();

        try {
            $handle = fopen($filePath, 'r');
            if (!$handle) {
                throw new \Exception('Unable to open CSV file');
            }

            // Skip header row if it exists
            $header = fgetcsv($handle);
            $hasHeader = $this->isHeaderRow($header);

            if (!$hasHeader) {
                rewind($handle); // Reset if first row is data
            }

            DB::beginTransaction();
            $rowNumber = $hasHeader ? 2 : 1;

            while (($row = fgetcsv($handle)) !== false) {
                if (empty(array_filter($row))) {
                    continue; // Skip empty rows
                }

                $data = $this->parseCsvRow($row);
                if ($data) {
                    $this->processParticipant($event, $data, $rowNumber);
                }
                $rowNumber++;
            }

            fclose($handle);
            DB::commit();

            return $this->getResults();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('CSV import failed', ['error' => $e->getMessage()]);
            $this->errors[] = ['row' => 0, 'error' => $e->getMessage()];
            return $this->getResults();
        }
    }

    /**
     * Import participants from array
     */
    public function importFromArray(Event $event, array $data): array
    {
        $this->reset();

        DB::beginTransaction();

        try {
            foreach ($data as $index => $participant) {
                $this->processParticipant($event, $participant, $index + 1);
            }

            DB::commit();
            return $this->getResults();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Array import failed', ['error' => $e->getMessage()]);
            $this->errors[] = ['row' => 0, 'error' => $e->getMessage()];
            return $this->getResults();
        }
    }

    /**
     * Process a single participant
     */
    protected function processParticipant(Event $event, array $data, int $rowNumber): void
    {
        // Validate data
        $validator = Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            $this->errors[] = [
                'row' => $rowNumber,
                'errors' => $validator->errors()->all()
            ];
            return;
        }

        // Check for duplicates
        $exists = Client::where('event_id', $event->id)
            ->where('email', $data['email'])
            ->exists();

        if ($exists) {
            $this->skipped[] = [
                'row' => $rowNumber,
                'email' => $data['email'],
                'reason' => 'Already registered'
            ];
            return;
        }

        // Create the client
        try {
            $client = Client::create([
                'event_id' => $event->id,
                'user_id' => auth()->id(),
                'name' => $data['name'],
                'email' => $data['email'],
                'notes' => $data['notes'] ?? null,
                'attendance_status' => 'pending',
                'registration_date' => now(),
            ]);

            // Create email campaign for the client
            $client->createEmailCampaign();

            $this->imported[] = [
                'row' => $rowNumber,
                'email' => $client->email,
                'name' => $client->name
            ];
        } catch (\Exception $e) {
            $this->errors[] = [
                'row' => $rowNumber,
                'error' => 'Failed to create participant: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Parse a CSV row into participant data
     */
    protected function parseCsvRow(array $row): ?array
    {
        // Handle different CSV formats
        if (count($row) >= 2) {
            return [
                'name' => trim($row[0]),
                'email' => trim($row[1]),
                'notes' => isset($row[2]) ? trim($row[2]) : null,
            ];
        } elseif (count($row) === 1) {
            // Single column - try to parse as email
            $email = trim($row[0]);
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return [
                    'name' => explode('@', $email)[0],
                    'email' => $email,
                    'notes' => null,
                ];
            }
        }

        return null;
    }

    /**
     * Check if a row is likely a header row
     */
    protected function isHeaderRow(?array $row): bool
    {
        if (!$row || count($row) === 0) {
            return false;
        }

        $firstValue = strtolower(trim($row[0] ?? ''));
        $headerKeywords = ['name', 'first', 'last', 'email', 'mail', 'participant', 'attendee'];

        foreach ($headerKeywords as $keyword) {
            if (str_contains($firstValue, $keyword)) {
                return true;
            }
        }

        // Check if first value is not an email
        return !filter_var($row[0], FILTER_VALIDATE_EMAIL);
    }

    /**
     * Reset import tracking arrays
     */
    protected function reset(): void
    {
        $this->errors = [];
        $this->imported = [];
        $this->skipped = [];
    }

    /**
     * Get import results
     */
    public function getResults(): array
    {
        return [
            'success' => count($this->errors) === 0,
            'imported_count' => count($this->imported),
            'skipped_count' => count($this->skipped),
            'error_count' => count($this->errors),
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'errors' => $this->errors,
        ];
    }
}