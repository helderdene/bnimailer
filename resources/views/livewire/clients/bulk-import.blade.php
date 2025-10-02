<?php

use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use App\Models\Event;
use App\Services\ClientBulkImportService;

new class extends Component {
    use WithFileUploads;

    public Event $event;
    public $csvFile;
    public $textInput = '';
    public $showModal = false;
    public $importResults = null;

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    public function openModal(): void
    {
        $this->showModal = true;
        $this->reset(['csvFile', 'textInput', 'importResults']);
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->reset(['csvFile', 'textInput', 'importResults']);
    }

    public function importFromFile(): void
    {
        $this->validate([
            'csvFile' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        try {
            // Get the real path of the uploaded file
            $tempPath = $this->csvFile->getRealPath();

            // Read the file content first
            if (!file_exists($tempPath)) {
                $this->addError('csvFile', 'Unable to read the uploaded file.');
                return;
            }

            $service = new ClientBulkImportService();
            $this->importResults = $service->importFromCsv($this->event, $tempPath);

            if ($this->importResults['imported_count'] > 0) {
                $this->dispatch('clients-imported');
            }
        } catch (\Exception $e) {
            $this->addError('csvFile', 'Import failed: ' . $e->getMessage());
        }

        // Reset the file input
        $this->csvFile = null;
    }

    public function importFromText(): void
    {
        $this->validate([
            'textInput' => 'required|string|min:5',
        ]);

        $data = $this->parseTextInput($this->textInput);

        if (empty($data)) {
            $this->addError('textInput', 'No valid email addresses found.');
            return;
        }

        $service = new ClientBulkImportService();
        $this->importResults = $service->importFromArray($this->event, $data);

        if ($this->importResults['imported_count'] > 0) {
            $this->dispatch('clients-imported');
        }
    }

    protected function parseTextInput(string $input): array
    {
        $data = [];
        $lines = array_filter(array_map('trim', explode("\n", $input)));

        foreach ($lines as $line) {
            // Try to extract email from the line
            if (preg_match('/([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $line, $matches)) {
                $email = $matches[1];

                // Try to extract name (everything before the email)
                $beforeEmail = trim(str_replace($email, '', $line));
                $beforeEmail = trim($beforeEmail, ',;| ');

                $name = !empty($beforeEmail) ? $beforeEmail : explode('@', $email)[0];

                $data[] = [
                    'name' => $name,
                    'email' => $email,
                ];
            }
        }

        return $data;
    }

    public function downloadSample(): void
    {
        $csv = "Name,Email\n";
        $csv .= "John Doe,john.doe@example.com\n";
        $csv .= "Jane Smith,jane.smith@example.com\n";
        $csv .= "Bob Johnson,bob@example.com\n";

        $this->dispatch('download-csv',
            content: $csv,
            filename: 'sample_participants.csv'
        );
    }
}; ?>

<div>
    <button wire:click="openModal"
        class="px-4 py-2 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 transition flex items-center gap-2 text-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
        </svg>
        Bulk Import
    </button>

    <!-- Modal Portal -->
    @if($showModal)
        <div>
            <!-- Teleport to body using Alpine.js -->
            <template x-teleport="body">
                <div class="fixed inset-0 z-[99999] overflow-y-auto"
                     x-data="{ open: @js($showModal) }"
                     x-show="open"
                     x-init="open = true">

                    <!-- Background overlay -->
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"
                         wire:click="closeModal"></div>

                    <!-- Modal container -->
                    <div class="fixed inset-0 z-10 overflow-y-auto">
                        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                            <!-- Modal panel -->
                            <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl"
                                 @click.stop>
                                <div class="bg-white px-6 py-6">
                                    <!-- Header -->
                                    <div class="flex items-center justify-between mb-4">
                                        <h2 class="text-xl font-bold text-gray-900">Import Participants</h2>
                                        <button wire:click="closeModal" class="text-gray-400 hover:text-gray-600">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>

                                    @if (!$importResults)
                                        <!-- Import Options -->
                                        <div class="space-y-6">
                                            <!-- CSV Upload -->
                                            <div class="border rounded-lg p-4">
                                                <h3 class="font-semibold mb-3">Option 1: Upload CSV File</h3>
                                                <div class="space-y-3">
                                                    <input type="file"
                                                           wire:model="csvFile"
                                                           accept=".csv,.txt"
                                                           class="block w-full text-sm text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 focus:outline-none">

                                                    @error('csvFile')
                                                        <div class="mt-2 p-2 bg-red-50 border border-red-200 rounded">
                                                            <p class="text-sm text-red-600">{{ $message }}</p>
                                                        </div>
                                                    @enderror

                                                    <div class="flex items-center gap-3">
                                                        <button wire:click="importFromFile"
                                                                wire:loading.attr="disabled"
                                                                @if(!$csvFile) disabled @endif
                                                                class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                                            <span wire:loading.remove wire:target="importFromFile">Import from CSV</span>
                                                            <span wire:loading wire:target="importFromFile">Importing...</span>
                                                        </button>

                                                        <button wire:click="downloadSample" type="button"
                                                                class="text-sm text-indigo-600 hover:text-indigo-700">
                                                            Download sample CSV
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Text Input -->
                                            <div class="border rounded-lg p-4">
                                                <h3 class="font-semibold mb-3">Option 2: Paste Email List</h3>
                                                <div class="space-y-3">
                                                    <textarea
                                                        wire:model="textInput"
                                                        rows="6"
                                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500"
                                                        placeholder="Paste emails here, one per line:
john.doe@example.com
Jane Smith, jane@example.com
bob@company.com"></textarea>

                                                    @error('textInput')
                                                        <p class="text-sm text-red-600">{{ $message }}</p>
                                                    @enderror

                                                    <button wire:click="importFromText"
                                                            wire:loading.attr="disabled"
                                                            @if(empty($textInput)) disabled @endif
                                                            class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed">
                                                        <span wire:loading.remove wire:target="importFromText">Import from Text</span>
                                                        <span wire:loading wire:target="importFromText">Importing...</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <!-- Import Results -->
                                        <div class="space-y-4">
                                            <!-- Summary -->
                                            <div class="bg-gray-50 rounded-lg p-4">
                                                <div class="grid grid-cols-3 gap-4 text-center">
                                                    <div>
                                                        <div class="text-2xl font-bold text-green-600">{{ $importResults['imported_count'] }}</div>
                                                        <div class="text-sm text-gray-600">Imported</div>
                                                    </div>
                                                    <div>
                                                        <div class="text-2xl font-bold text-yellow-600">{{ $importResults['skipped_count'] }}</div>
                                                        <div class="text-sm text-gray-600">Skipped</div>
                                                    </div>
                                                    <div>
                                                        <div class="text-2xl font-bold text-red-600">{{ $importResults['error_count'] }}</div>
                                                        <div class="text-sm text-gray-600">Errors</div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Errors -->
                                            @if (count($importResults['errors']) > 0)
                                                <div class="border border-red-200 bg-red-50 rounded-lg p-4">
                                                    <h4 class="font-semibold text-red-900 mb-2">Errors:</h4>
                                                    <div class="max-h-32 overflow-y-auto space-y-1">
                                                        @foreach ($importResults['errors'] as $error)
                                                            <div class="text-sm text-red-700">
                                                                Line {{ $error['row'] }}:
                                                                @if(isset($error['errors']))
                                                                    {{ implode(', ', $error['errors']) }}
                                                                @else
                                                                    {{ $error['error'] ?? 'Unknown error' }}
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- Skipped -->
                                            @if (count($importResults['skipped']) > 0)
                                                <div class="border border-yellow-200 bg-yellow-50 rounded-lg p-4">
                                                    <h4 class="font-semibold text-yellow-900 mb-2">Skipped (Already Exists):</h4>
                                                    <div class="max-h-32 overflow-y-auto space-y-1">
                                                        @foreach ($importResults['skipped'] as $skip)
                                                            <div class="text-sm text-yellow-700">
                                                                {{ $skip['email'] }}
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <!-- Actions -->
                                            <div class="flex justify-end gap-3 pt-4">
                                                <button wire:click="openModal" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                                    Import More
                                                </button>
                                                <button wire:click="closeModal" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                                                    Done
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif

    <script>
        window.addEventListener('download-csv', event => {
            const blob = new Blob([event.detail.content], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = event.detail.filename;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        });
    </script>
</div>