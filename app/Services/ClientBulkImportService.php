<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use League\Csv\Statement;

class ClientBulkImportService
{
    protected array $errors = [];
    protected array $imported = [];
    protected array $skipped = [];

    public function importFromCsv(Event $event, $file): array
    {
        $this->reset();

        try {
            $csv = Reader::createFromPath($file->getRealPath(), 'r');
            $csv->setHeaderOffset(0);

            $records = Statement::create()->process($csv);

            DB::beginTransaction();

            foreach ($records as $row => $record) {
                $this->processRow($event, $record, $row + 2);
            }

            DB::commit();

            return $this->getResults();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk import failed', ['error' => $e->getMessage()]);
            $this->errors[] = ['row' => 0, 'error' => 'Import failed: ' . $e->getMessage()];
            return $this->getResults();
        }
    }

    public function importFromArray(Event $event, array $data): array
    {
        $this->reset();

        DB::beginTransaction();

        try {
            foreach ($data as $index => $record) {
                $this->processRow($event, $record, $index + 1);
            }

            DB::commit();

            return $this->getResults();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Bulk import failed', ['error' => $e->getMessage()]);
            $this->errors[] = ['row' => 0, 'error' => 'Import failed: ' . $e->getMessage()];
            return $this->getResults();
        }
    }

    protected function processRow(Event $event, array $record, int $rowNumber): void
    {
        $data = $this->normalizeData($record);

        $validator = $this->validateData($data);

        if ($validator->fails()) {
            $this->errors[] = [
                'row' => $rowNumber,
                'data' => $data,
                'errors' => $validator->errors()->all()
            ];
            return;
        }

        $existingClient = Client::where('event_id', $event->id)
            ->where('email', $data['email'])
            ->first();

        if ($existingClient) {
            $this->skipped[] = [
                'row' => $rowNumber,
                'email' => $data['email'],
                'reason' => 'Email already exists for this event'
            ];
            return;
        }

        try {
            $client = Client::create([
                'event_id' => $event->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'notes' => $data['notes'] ?? null,
                'attendance_status' => $data['attendance_status'] ?? 'pending',
                'registration_date' => $data['registration_date'] ?? now(),
            ]);

            $client->createEmailCampaign();

            $this->imported[] = [
                'row' => $rowNumber,
                'client_id' => $client->id,
                'email' => $client->email,
                'name' => $client->name
            ];
        } catch (\Exception $e) {
            $this->errors[] = [
                'row' => $rowNumber,
                'data' => $data,
                'error' => 'Failed to create client: ' . $e->getMessage()
            ];
        }
    }

    protected function normalizeData(array $record): array
    {
        $normalized = [];

        foreach ($record as $key => $value) {
            $normalizedKey = $this->normalizeFieldName($key);
            $normalized[$normalizedKey] = trim($value);
        }

        if (isset($normalized['first_name']) && isset($normalized['last_name'])) {
            $normalized['name'] = trim($normalized['first_name'] . ' ' . $normalized['last_name']);
        }

        if (!isset($normalized['name']) && isset($normalized['full_name'])) {
            $normalized['name'] = $normalized['full_name'];
        }

        return $normalized;
    }

    protected function normalizeFieldName(string $field): string
    {
        $field = strtolower(trim($field));
        $field = str_replace([' ', '-'], '_', $field);

        $mappings = [
            'e_mail' => 'email',
            'email_address' => 'email',
            'participant_name' => 'name',
            'attendee_name' => 'name',
            'client_name' => 'name',
            'comments' => 'notes',
            'note' => 'notes',
            'status' => 'attendance_status',
            'attendance' => 'attendance_status',
        ];

        return $mappings[$field] ?? $field;
    }

    protected function validateData(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'notes' => 'nullable|string|max:1000',
            'attendance_status' => 'nullable|in:pending,attended,did_not_attend',
            'registration_date' => 'nullable|date',
        ]);
    }

    protected function reset(): void
    {
        $this->errors = [];
        $this->imported = [];
        $this->skipped = [];
    }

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

    public function generateSampleCsv(): string
    {
        $headers = ['Name', 'Email', 'Notes', 'Attendance Status'];
        $samples = [
            ['John Doe', 'john.doe@example.com', 'VIP client', 'pending'],
            ['Jane Smith', 'jane.smith@example.com', 'New participant', 'pending'],
            ['Bob Johnson', 'bob.johnson@example.com', '', 'pending'],
        ];

        $csv = implode(',', $headers) . "\n";
        foreach ($samples as $sample) {
            $csv .= implode(',', array_map(fn($v) => '"' . $v . '"', $sample)) . "\n";
        }

        return $csv;
    }
}