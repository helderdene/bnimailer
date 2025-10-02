<?php

use Livewire\Volt\Component;
use App\Models\Event;

new class extends Component {
    public Event $event;
    public bool $isExporting = false;
    public string $exportStatus = '';

    public function mount(Event $event)
    {
        $this->event = $event;
    }

    public function exportReport()
    {
        try {
            // Check authorization
            if (!auth()->user()->can('exportReport', $this->event)) {
                $this->exportStatus = 'You are not authorized to export this report.';
                return;
            }

            $this->isExporting = true;
            $this->exportStatus = 'Generating report...';

            // Generate the download URL
            $downloadUrl = route('events.attendance-report.export', $this->event);

            // Use JavaScript to trigger the download
            $this->dispatch('download-file', url: $downloadUrl);

            // Reset status after a delay
            $this->exportStatus = 'Report downloaded successfully!';
            $this->isExporting = false;

            // Clear success message after 3 seconds
            $this->dispatch('clear-message');

        } catch (\Exception $e) {
            $this->isExporting = false;
            $this->exportStatus = 'Failed to generate report. Please try again.';
            logger()->error('Export failed', ['error' => $e->getMessage()]);

            // Clear error message after 5 seconds
            $this->dispatch('clear-error-message');
        }
    }
}; ?>

<div x-data="{
        showMessage: false,
        isError: false,
        message: @entangle('exportStatus').live
    }"
    x-init="
        $wire.on('download-file', (event) => {
            const link = document.createElement('a');
            link.href = event.url;
            link.download = '';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            showMessage = true;
            isError = false;
            setTimeout(() => { showMessage = false; }, 3000);
        });

        $wire.on('clear-message', () => {
            setTimeout(() => {
                showMessage = false;
                $wire.set('exportStatus', '');
            }, 3000);
        });

        $wire.on('clear-error-message', () => {
            showMessage = true;
            isError = true;
            setTimeout(() => {
                showMessage = false;
                $wire.set('exportStatus', '');
            }, 5000);
        });
    ">

    <!-- Export Button -->
    <button
        wire:click="exportReport"
        wire:loading.attr="disabled"
        class="action-btn action-btn-secondary"
        :disabled="$wire.isExporting">

        <flux:icon name="document-arrow-down" class="w-4 h-4" wire:loading.remove wire:target="exportReport" />

        <svg wire:loading wire:target="exportReport" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>

        <span wire:loading.remove wire:target="exportReport">Export Report</span>
        <span wire:loading wire:target="exportReport">Generating...</span>
    </button>

    <!-- Status Message Toast -->
    <div x-show="showMessage"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 transform translate-y-2"
         x-transition:enter-end="opacity-100 transform translate-y-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 transform translate-y-0"
         x-transition:leave-end="opacity-0 transform translate-y-2"
         class="fixed bottom-4 right-4 z-50">

        <div :class="isError ? 'bg-red-500' : 'bg-green-500'"
             class="text-white px-6 py-3 rounded-lg shadow-lg flex items-center gap-3">

            <template x-if="!isError">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </template>

            <template x-if="isError">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
            </template>

            <span x-text="message"></span>
        </div>
    </div>
</div>