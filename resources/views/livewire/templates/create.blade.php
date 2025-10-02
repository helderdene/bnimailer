<?php

use App\Models\EmailTemplate;
use App\Services\EmailTemplateService;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    #[Validate('required|string|max:255')]
    public $name = '';

    #[Validate('required|string|in:reminder_5_days,reminder_1_day,attendance_yes,attendance_no,follow_up')]
    public $type = 'reminder_5_days';

    #[Validate('required|string|max:500')]
    public $subject = '';

    #[Validate('required|string')]
    public $body = '';

    public $is_active = true;

    public function with(): array
    {
        return [
            'types' => EmailTemplate::TYPES,
            'availableVariables' => (new EmailTemplateService())->getVariableDescriptions(),
        ];
    }

    public function saveTemplate()
    {
        try {
            $this->validate();

            $service = new EmailTemplateService();

            $validation = $service->validateTemplate([
                'subject' => $this->subject,
                'body' => $this->body,
            ]);

            if (!$validation['valid']) {
                $this->addError('body', implode(', ', $validation['errors']));
                return;
            }

            $service->createTemplate([
                'name' => $this->name,
                'type' => $this->type,
                'subject' => $this->subject,
                'body' => $this->body,
                'is_active' => $this->is_active,
                'user_id' => Auth::id(),
            ]);

            session()->flash('success', 'Template created successfully!');
            return redirect()->route('templates.index');
        } catch (\Exception $e) {
            \Log::error('Template creation error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            $this->addError('body', 'Failed to save template: ' . $e->getMessage());
        }
    }

    public function cancel()
    {
        return redirect()->route('templates.index');
    }
}; ?>

<div>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        /* Modern Card Styles */
        .modern-card {
            background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);
            border-radius: 16px;
            padding: 24px;
            box-shadow:
                0 1px 2px rgba(0, 0, 0, 0.04),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Animations */
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-slide-up {
            animation: slideUp 0.5s ease forwards;
        }

        /* Form Section Styles */
        .form-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(0, 0, 0, 0.06);
            margin-bottom: 20px;
        }

        .form-section-header {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .form-section-title {
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
    </style>

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Create Email Template
                </h1>
                <p class="text-gray-500 mt-1 text-sm">Design a new email template for your automated campaigns</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('templates.index') }}"
                   class="px-4 py-2 text-gray-600 hover:text-gray-900 transition-colors flex items-center gap-2">
                    <flux:icon name="arrow-left" class="w-4 h-4" />
                    Back to Templates
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column - Main Form -->
        <div class="lg:col-span-2">
            <div class="modern-card animate-slide-up" style="animation-delay: 0.1s;">
                <!-- Basic Information Section -->
                <div class="form-section">
                    <div class="form-section-header">
                        <flux:icon name="information-circle" class="w-5 h-5 text-indigo-600" />
                        <h3 class="form-section-title">Basic Information</h3>
                    </div>

                    <div class="space-y-4">
                        <!-- Name Field -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Template Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   wire:model="name"
                                   placeholder="e.g., Weekly Meeting Reminder"
                                   class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all @error('name') border-red-300 bg-red-50 @enderror">
                            @error('name')
                                <p class="mt-1 text-sm text-red-600 flex items-center gap-1">
                                    <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Type Field -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Email Type <span class="text-red-500">*</span>
                            </label>
                            <select wire:model="type"
                                    class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all @error('type') border-red-300 bg-red-50 @enderror">
                                @foreach($types as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('type')
                                <p class="mt-1 text-sm text-red-600 flex items-center gap-1">
                                    <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Email Content Section -->
                <div class="form-section">
                    <div class="form-section-header">
                        <flux:icon name="envelope" class="w-5 h-5 text-indigo-600" />
                        <h3 class="form-section-title">Email Content</h3>
                    </div>

                    <div class="space-y-4">
                        <!-- Subject Field -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Subject Line <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   wire:model="subject"
                                   placeholder="e.g., Reminder: @{{event_title}} on @{{event_date}}"
                                   class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent transition-all @error('subject') border-red-300 bg-red-50 @enderror">
                            @error('subject')
                                <p class="mt-1 text-sm text-red-600 flex items-center gap-1">
                                    <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Body Field -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Email Body <span class="text-red-500">*</span>
                            </label>

                            <!-- Quill Editor Container -->
                            <div wire:ignore>
                                <style>
                                    /* Custom Quill styling to match form */
                                    #quill-editor-wrapper .ql-toolbar {
                                        background: #f9fafb;
                                        border: 1px solid #e5e7eb;
                                        border-radius: 8px 8px 0 0;
                                        padding: 12px;
                                    }

                                    #quill-editor-wrapper .ql-container {
                                        border: 1px solid #e5e7eb;
                                        border-top: none;
                                        border-radius: 0 0 8px 8px;
                                        font-family: Arial, sans-serif;
                                        font-size: 14px;
                                    }

                                    #quill-editor-wrapper .ql-editor {
                                        min-height: 350px;
                                        padding: 16px;
                                    }

                                    #quill-editor-wrapper .ql-editor.ql-blank::before {
                                        color: #9ca3af;
                                        font-style: normal;
                                    }

                                    /* Error state styling */
                                    #quill-editor-wrapper.error .ql-toolbar,
                                    #quill-editor-wrapper.error .ql-container {
                                        border-color: #fca5a5;
                                        background-color: #fef2f2;
                                    }

                                    /* Toolbar button hover states */
                                    #quill-editor-wrapper .ql-toolbar button:hover {
                                        background: white;
                                        border-radius: 4px;
                                    }

                                    #quill-editor-wrapper .ql-toolbar button.ql-active {
                                        background: #e0e7ff;
                                        border-radius: 4px;
                                    }

                                    /* Focus state */
                                    #quill-editor-wrapper .ql-container.ql-snow:focus-within {
                                        outline: none;
                                        border-color: #818cf8;
                                        box-shadow: 0 0 0 3px rgba(129, 140, 248, 0.1);
                                    }

                                    /* Image styling within editor */
                                    #quill-editor-wrapper .ql-editor img {
                                        max-width: 100%;
                                        height: auto;
                                        display: block;
                                        margin: 10px 0;
                                    }
                                </style>

                                <div id="quill-editor-wrapper" class="@error('body') error @enderror">
                                    <div id="quill-editor"></div>
                                </div>
                            </div>

<script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    if (typeof Quill === 'undefined') {
                                        console.error('Quill is not loaded');
                                        return;
                                    }

                                    const quillContainer = document.getElementById('quill-editor');
                                    if (!quillContainer || quillContainer.dataset.initialized) return;

                                    // Initialize Quill
                                    const quill = new Quill('#quill-editor', {
                                        theme: 'snow',
                                        placeholder: 'Compose your email template...',
                                        modules: {
                                            toolbar: {
                                                container: [
                                                    ['bold', 'italic', 'underline'],
                                                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                                                    ['link', 'image'],
                                                    [{ 'align': [] }],
                                                    ['clean']
                                                ],
                                                handlers: {
                                                    image: function() {
                                                        const url = prompt('Enter image URL (must be publicly accessible):');
                                                        if (url) {
                                                            const range = this.quill.getSelection();
                                                            this.quill.insertEmbed(range.index, 'image', url, 'user');
                                                            this.quill.setSelection(range.index + 1);
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    });

                                    // Set initial content
                                    const defaultTemplate = '@verbatim<p>Hi {{participant_name}},</p><p><br></p><p>This is a reminder about {{event_title}} scheduled for {{event_date}} at {{event_time}}.</p><p><br></p><p>Best regards,</p>@endverbatim';
                                    const initialContent = @js($body) || defaultTemplate;
                                    quill.root.innerHTML = initialContent;

                                    // Mark as initialized
                                    quillContainer.dataset.initialized = 'true';

                                    // Sync to Livewire on text change
                                    quill.on('text-change', function() {
                                        @this.set('body', quill.root.innerHTML);
                                    });

                                    // Also sync immediately
                                    @this.set('body', quill.root.innerHTML);
                                });
                            </script>

                            @error('body')
                                <p class="mt-2 text-sm text-red-600 flex items-center gap-1">
                                    <flux:icon name="exclamation-circle" class="w-4 h-4" />
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div class="form-section">
                    <div class="form-section-header">
                        <flux:icon name="cog-6-tooth" class="w-5 h-5 text-indigo-600" />
                        <h3 class="form-section-title">Settings</h3>
                    </div>

                    <!-- Active Toggle -->
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-gray-50 to-slate-50 rounded-lg">
                        <div>
                            <label for="active-toggle" class="text-sm font-semibold text-gray-700">
                                Template Status
                            </label>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Active templates will be used for sending emails
                            </p>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox"
                                   id="active-toggle"
                                   wire:model="is_active"
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-indigo-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-gradient-to-r peer-checked:from-indigo-600 peer-checked:to-purple-600"></div>
                            <span class="ml-3 text-sm font-medium {{ $is_active ? 'text-indigo-700' : 'text-gray-500' }}">
                                {{ $is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </label>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-3 pt-4">
                    <button type="button"
                            wire:click="cancel"
                            class="px-6 py-2.5 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 font-medium transition-all">
                        Cancel
                    </button>
                    <button type="button"
                            wire:click="saveTemplate"
                            class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 font-medium shadow-md hover:shadow-lg transition-all">
                        <span class="flex items-center gap-2">
                            <flux:icon name="check" class="w-4 h-4" />
                            Create Template
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Column - Variable Reference -->
        <div class="lg:col-span-1">
            <div class="modern-card animate-slide-up sticky top-4" style="animation-delay: 0.2s;">
                <div class="form-section-header mb-4">
                    <flux:icon name="code-bracket" class="w-5 h-5 text-purple-600" />
                    <h3 class="form-section-title">Available Variables</h3>
                </div>

                <div class="space-y-3">
                    <p class="text-xs text-gray-600">Available variables you can use in your template</p>

                    <div class="space-y-2">
                        @foreach($availableVariables as $var => $description)
                            <div class="p-3 bg-gradient-to-r from-gray-50 to-slate-50 rounded-lg border border-gray-200">
                                <div class="flex items-start gap-2">
                                    <flux:icon name="hashtag" class="w-4 h-4 text-gray-400 mt-0.5" />
                                    <div class="flex-1">
                                        <code class="text-xs font-semibold text-indigo-700 block mb-1">&#123;&#123; {{ $var }} &#125;&#125;</code>
                                        <p class="text-xs text-gray-600">{{ $description }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Tips Section -->
                <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                    <div class="flex items-start gap-2">
                        <flux:icon name="light-bulb" class="w-5 h-5 text-blue-600 flex-shrink-0" />
                        <div>
                            <p class="text-sm font-semibold text-blue-900 mb-1">Pro Tips</p>
                            <ul class="text-xs text-blue-700 space-y-1">
                                <li>• Use variables to personalize emails</li>
                                <li>• Keep subject lines under 50 characters</li>
                                <li>• Test your template before activating</li>
                                <li>• Use clear call-to-action buttons</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Image Warning -->
                <div class="mt-4 p-4 bg-amber-50 rounded-lg border border-amber-200">
                    <div class="flex items-start gap-2">
                        <flux:icon name="exclamation-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0" />
                        <div>
                            <p class="text-sm font-semibold text-amber-900 mb-1">Images in Emails</p>
                            <p class="text-xs text-amber-700">
                                For images to display correctly in emails, use the image URL button in the editor toolbar and enter a publicly accessible image URL (e.g., https://example.com/image.jpg). Uploading images directly may not work in all email clients.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Loading State -->
    <div wire:loading wire:target="saveTemplate" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 flex items-center gap-3">
            <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-gray-700 font-medium">Creating template...</span>
        </div>
    </div>

</div>