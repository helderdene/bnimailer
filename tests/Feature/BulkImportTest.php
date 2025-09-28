<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Client;
use App\Services\ClientBulkImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BulkImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_import_clients_from_array()
    {
        $event = Event::factory()->create();
        $service = new ClientBulkImportService();

        $data = [
            ['name' => 'John Doe', 'email' => 'john@example.com', 'notes' => 'VIP'],
            ['name' => 'Jane Smith', 'email' => 'jane@example.com', 'notes' => null],
            ['name' => 'Bob Johnson', 'email' => 'bob@example.com', 'notes' => 'New client'],
        ];

        $result = $service->importFromArray($event, $data);

        $this->assertTrue($result['success']);
        $this->assertEquals(3, $result['imported_count']);
        $this->assertEquals(0, $result['error_count']);
        $this->assertEquals(0, $result['skipped_count']);

        $this->assertDatabaseHas('clients', [
            'event_id' => $event->id,
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'notes' => 'VIP',
        ]);

        $this->assertDatabaseHas('clients', [
            'event_id' => $event->id,
            'name' => 'Jane Smith',
            'email' => 'jane@example.com',
        ]);

        $this->assertDatabaseHas('clients', [
            'event_id' => $event->id,
            'name' => 'Bob Johnson',
            'email' => 'bob@example.com',
            'notes' => 'New client',
        ]);
    }

    public function test_skips_duplicate_emails()
    {
        $event = Event::factory()->create();
        $existingClient = Client::factory()->create([
            'event_id' => $event->id,
            'email' => 'existing@example.com',
        ]);

        $service = new ClientBulkImportService();
        $data = [
            ['name' => 'New User', 'email' => 'new@example.com'],
            ['name' => 'Duplicate User', 'email' => 'existing@example.com'],
        ];

        $result = $service->importFromArray($event, $data);

        $this->assertTrue($result['success']);
        $this->assertEquals(1, $result['imported_count']);
        $this->assertEquals(1, $result['skipped_count']);
        $this->assertEquals(0, $result['error_count']);
    }

    public function test_validates_required_fields()
    {
        $event = Event::factory()->create();
        $service = new ClientBulkImportService();

        $data = [
            ['name' => '', 'email' => 'valid@example.com'],
            ['name' => 'Valid Name', 'email' => 'invalid-email'],
            ['name' => 'Valid Name', 'email' => 'valid2@example.com'],
        ];

        $result = $service->importFromArray($event, $data);

        $this->assertFalse($result['success']);
        $this->assertEquals(1, $result['imported_count']);
        $this->assertEquals(2, $result['error_count']);
        $this->assertEquals(0, $result['skipped_count']);

        $this->assertDatabaseHas('clients', [
            'event_id' => $event->id,
            'email' => 'valid2@example.com',
        ]);

        $this->assertDatabaseMissing('clients', [
            'event_id' => $event->id,
            'email' => 'valid@example.com',
        ]);

        $this->assertDatabaseMissing('clients', [
            'event_id' => $event->id,
            'email' => 'invalid-email',
        ]);
    }

    public function test_import_creates_email_campaigns()
    {
        $event = Event::factory()->create();
        $service = new ClientBulkImportService();

        $data = [
            ['name' => 'Test User', 'email' => 'test@example.com'],
        ];

        $result = $service->importFromArray($event, $data);

        $this->assertTrue($result['success']);

        $client = Client::where('email', 'test@example.com')->first();
        $this->assertNotNull($client);

        $emailJobs = $client->emailJobs()->get();
        $this->assertGreaterThan(0, $emailJobs->count());
    }

    public function test_can_parse_csv_content()
    {
        $event = Event::factory()->create();
        $service = new ClientBulkImportService();

        $csvContent = "Name,Email,Notes\n";
        $csvContent .= "John Doe,john@example.com,VIP\n";
        $csvContent .= "Jane Smith,jane@example.com,\n";

        $file = UploadedFile::fake()->createWithContent('test.csv', $csvContent);

        $result = $service->importFromCsv($event, $file);

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['imported_count']);
        $this->assertEquals(0, $result['error_count']);
        $this->assertEquals(0, $result['skipped_count']);
    }
}