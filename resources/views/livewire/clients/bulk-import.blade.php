<?php

use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use App\Models\Event;
use App\Services\ClientBulkImportService;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithFileUploads;

    public Event $event;
    public $csvFile;
    public $textInput = '';
    public $importType = 'csv';
    public $showModal = false;
    public $importResults = null;
    public $processing = false;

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

    public function import(): void
    {
        $this->processing = true;

        try {
            if ($this->importType === 'csv') {
                $this->validate([
                    'csvFile' => 'required|file|mimes:csv,txt|max:10240',
                ]);

                $service = new ClientBulkImportService();
                $this->importResults = $service->importFromCsv($this->event, $this->csvFile);
            } else {
                $this->validate([
                    'textInput' => 'required|string',
                ]);

                $data = $this->parseTextInput($this->textInput);
                if (empty($data)) {
                    $this->addError('textInput', 'No valid data found to import.');
                    $this->processing = false;
                    return;
                }

                $service = new ClientBulkImportService();
                $this->importResults = $service->importFromArray($this->event, $data);
            }

            if ($this->importResults['success'] && $this->importResults['imported_count'] > 0) {
                session()->flash('success', "Successfully imported {$this->importResults['imported_count']} participants.");
                $this->dispatch('clients-imported');
            }
        } catch (\Exception $e) {
            $this->addError('import', 'Import failed: ' . $e->getMessage());
        } finally {
            $this->processing = false;
        }
    }

    protected function parseTextInput(string $input): array
    {
        $data = [];
        $lines = array_filter(array_map('trim', explode("\n", $input)));

        foreach ($lines as $line) {
            if (strpos($line, ',') !== false) {
                $parts = str_getcsv($line);
                if (count($parts) >= 2) {
                    $data[] = [
                        'name' => trim($parts[0]),
                        'email' => trim($parts[1]),
                        'notes' => isset($parts[2]) ? trim($parts[2]) : null,
                    ];
                }
            } elseif (strpos($line, "\t") !== false) {
                $parts = explode("\t", $line);
                if (count($parts) >= 2) {
                    $data[] = [
                        'name' => trim($parts[0]),
                        'email' => trim($parts[1]),
                        'notes' => isset($parts[2]) ? trim($parts[2]) : null,
                    ];
                }
            } elseif (filter_var($line, FILTER_VALIDATE_EMAIL)) {
                $data[] = [
                    'name' => strstr($line, '@', true),
                    'email' => $line,
                    'notes' => null,
                ];
            }
        }

        return $data;
    }

    public function downloadSample(): void
    {
        $service = new ClientBulkImportService();
        $csv = $service->generateSampleCsv();

        $this->dispatch('download-csv',
            content: $csv,
            filename: 'sample_participants.csv'
        );
    }
}; ?>

<div>
    <style>
        /* Modern Input Styles */
        .modal-input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }

        .modal-input:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .modal-textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            resize: vertical;
            min-height: 200px;
        }

        .modal-textarea:focus {
            outline: none;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        .tab-button {
            flex: 1;
            padding: 10px;
            text-align: center;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            background: none;
        }

        .tab-button.active {
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
        }

        .tab-button:not(.active) {
            background: #f8fafc;
            color: #64748b;
        }

        .tab-button:not(.active):hover {
            background: #f1f5f9;
        }

        .btn-primary {
            padding: 10px 24px;
            background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);
            color: white;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(99, 102, 241, 0.3);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-secondary {
            padding: 10px 24px;
            background: #f8fafc;
            color: #64748b;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
            border-color: #cbd5e1;
        }

        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .form-description {
            margin-top: 6px;
            font-size: 13px;
            color: #64748b;
        }

        .sample-button {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: transparent;
            color: #6366f1;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .sample-button:hover {
            background: #f0f9ff;
            border-color: #6366f1;
        }
    </style>

    <button wire:click="openModal"
        class="px-4 py-2 bg-emerald-100 text-emerald-700 font-medium rounded-lg hover:bg-emerald-200 transition-all duration-200 flex items-center gap-2 text-sm">
        <flux:icon name="arrow-up-tray" class="w-4 h-4" />
        Bulk Import
    </button>

    <flux:modal wire:model="showModal" name="bulk-import-modal" class="max-w-2xl">
        <div class="p-6">
            <!-- Header -->
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-900">Bulk Import Participants</h2>
                <p class="text-gray-500 mt-1">Import multiple participants at once for {{ $event->name }}</p>
            </div>

            @if (!$importResults)
                <div class="space-y-6">
                    <!-- Tab Buttons -->
                    <div class="flex rounded-lg overflow-hidden border border-gray-200">
                        <button type="button"
                                wire:click="$set('importType', 'csv')"
                                class="tab-button {{ $importType === 'csv' ? 'active' : '' }}">
                            <flux:icon name="document-arrow-up" class="w-4 h-4 inline mr-2" />
                            CSV Upload
                        </button>
                        <button type="button"
                                wire:click="$set('importType', 'text')"
                                class="tab-button {{ $importType === 'text' ? 'active' : '' }}">
                            <flux:icon name="clipboard-document-list" class="w-4 h-4 inline mr-2" />
                            Copy & Paste
                        </button>
                    </div>

                    <!-- Tab Content -->
                    @if ($importType === 'csv')
                        <div class="space-y-4">
                            <div>
                                <label class="form-label">Upload CSV File</label>
                                <div class="mt-2">
                                    <input type="file"
                                           wire:model="csvFile"
                                           accept=".csv,.txt"
                                           class="modal-input">
                                </div>
                                @error('csvFile')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-900 font-medium mb-2">CSV Format:</p>
                                <p class="text-sm text-blue-700">Your CSV should contain columns: Name, Email, Notes (optional)</p>
                                <button wire:click="downloadSample" type="button" class="sample-button mt-3">
                                    <flux:icon name="arrow-down-tray" class="w-4 h-4" />
                                    Download Sample CSV
                                </button>
                            </div>
                        </div>
                    @else
                        <div class="space-y-4">
                            <div>
                                <label class="form-label">Paste Participant Data</label>
                                <textarea
                                    wire:model="textInput"
                                    class="modal-textarea"
                                    placeholder="Enter participant data (one per line):&#10;John Doe, john@example.com, Optional notes&#10;Jane Smith, jane@example.com&#10;bob@example.com"
                                ></textarea>
                                @error('textInput')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <p class="text-sm text-blue-900 font-medium mb-2">Supported Formats:</p>
                                <ul class="text-sm text-blue-700 space-y-1">
                                    <li>• Name, Email, Notes (comma-separated)</li>
                                    <li>• Name[TAB]Email[TAB]Notes (tab-separated)</li>
                                    <li>• Just email addresses (name will be extracted)</li>
                                </ul>
                            </div>
                        </div>
                    @endif

                    @error('import')
                        <div class="rounded-md bg-red-50 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-red-800">{{ $message }}</p>
                                </div>
                            </div>
                        </div>
                    @enderror

                    <!-- Actions -->
                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button wire:click="closeModal" type="button" class="btn-secondary">
                            Cancel
                        </button>
                        <button wire:click="import" type="button" class="btn-primary" wire:loading.attr="disabled">
                            <svg wire:loading wire:target="import" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span wire:loading.remove wire:target="import">Import Participants</span>
                            <span wire:loading wire:target="import">Importing...</span>
                        </button>
                    </div>
                </div>
            @else
                <!-- Results Section -->
                <div class="space-y-6">
                    @if ($importResults['success'])
                        <div class="rounded-md bg-green-50 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-green-800">
                                        Successfully imported {{ $importResults['imported_count'] }} participants!
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="rounded-md bg-red-50 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-red-800">
                                        Import completed with errors. Please review the details below.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Statistics -->
                    <div class="grid grid-cols-3 gap-4">
                        <div class="text-center p-4 bg-gradient-to-br from-green-50 to-emerald-50 rounded-lg border border-green-200">
                            <div class="text-2xl font-bold text-green-600">{{ $importResults['imported_count'] }}</div>
                            <div class="text-sm text-green-700 font-medium">Imported</div>
                        </div>
                        <div class="text-center p-4 bg-gradient-to-br from-yellow-50 to-amber-50 rounded-lg border border-yellow-200">
                            <div class="text-2xl font-bold text-yellow-600">{{ $importResults['skipped_count'] }}</div>
                            <div class="text-sm text-yellow-700 font-medium">Skipped</div>
                        </div>
                        <div class="text-center p-4 bg-gradient-to-br from-red-50 to-pink-50 rounded-lg border border-red-200">
                            <div class="text-2xl font-bold text-red-600">{{ $importResults['error_count'] }}</div>
                            <div class="text-sm text-red-700 font-medium">Errors</div>
                        </div>
                    </div>

                    <!-- Error Details -->
                    @if (count($importResults['errors']) > 0)
                        <div class="bg-red-50 rounded-lg p-4 border border-red-200">
                            <h4 class="font-semibold text-red-900 mb-3">Import Errors:</h4>
                            <div class="max-h-40 overflow-y-auto space-y-2">
                                @foreach ($importResults['errors'] as $error)
                                    <div class="text-sm text-red-700">
                                        <span class="font-medium">Row {{ $error['row'] }}:</span>
                                        @if (isset($error['errors']))
                                            {{ implode(', ', $error['errors']) }}
                                        @else
                                            {{ $error['error'] }}
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Skipped Details -->
                    @if (count($importResults['skipped']) > 0)
                        <div class="bg-yellow-50 rounded-lg p-4 border border-yellow-200">
                            <h4 class="font-semibold text-yellow-900 mb-3">Skipped (Duplicates):</h4>
                            <div class="max-h-40 overflow-y-auto space-y-1">
                                @foreach ($importResults['skipped'] as $skip)
                                    <div class="text-sm text-yellow-700">
                                        <span class="font-medium">Row {{ $skip['row'] }}:</span> {{ $skip['email'] }} - {{ $skip['reason'] }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- Actions -->
                    <div class="flex justify-end gap-3 pt-4 border-t">
                        <button wire:click="openModal" type="button" class="btn-secondary">
                            Import More
                        </button>
                        <button wire:click="closeModal" type="button" class="btn-primary">
                            Done
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </flux:modal>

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