<?php

use App\Models\EmailTemplate;
use App\Services\EmailTemplateService;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component {
    public $templateId;
    public $template;

    #[Validate('required|string|max:255')]
    public $name = '';

    #[Validate('required|string|in:reminder_5_days,reminder_1_day,follow_up_attended,follow_up_not_attended,follow_up_1_day,event_cancelled,event_modified')]
    public $type = 'reminder_5_days';

    #[Validate('required|string|max:500')]
    public $subject = '';

    #[Validate('required|string')]
    public $body = '';

    public $is_active = true;
    public $imageUrl = '';
    public $showImageModal = false;

    public function mount($templateId)
    {
        $this->templateId = $templateId;
        $this->template = EmailTemplate::findOrFail($templateId);

        // Check if template can be edited
        if ($this->template->is_default) {
            session()->flash('error', 'Default templates cannot be edited.');
            return redirect()->route('templates.index');
        }

        // Load template data
        $this->name = $this->template->name;
        $this->type = $this->template->type;
        $this->subject = $this->template->subject;
        $this->body = $this->template->body;
        $this->is_active = $this->template->is_active;
    }

    public function with(): array
    {
        return [
            'types' => EmailTemplate::TYPES,
            'availableVariables' => (new EmailTemplateService())->getVariableDescriptions(),
        ];
    }

    public function updateTemplate()
    {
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

        $service->updateTemplate($this->template, [
            'name' => $this->name,
            'type' => $this->type,
            'subject' => $this->subject,
            'body' => $this->body,
            'is_active' => $this->is_active,
        ]);

        session()->flash('success', 'Template updated successfully!');
        return redirect()->route('templates.index');
    }

    public function insertVariable($variable)
    {
        $this->body .= ' {{' . $variable . '}}';
    }

    public function insertImage($url)
    {
        $imgTag = '<img src="' . $url . '" alt="Email Image" style="max-width: 100%; height: auto;">';
        $this->body .= "\n" . $imgTag . "\n";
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
                <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                    Edit Email Template
                </h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">Modify your email template settings and content</p>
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

                            <!-- Editor Toolbar -->
                            <div class="border border-gray-200 rounded-t-lg bg-gray-50 px-3 py-2 flex items-center gap-2 flex-wrap">
                                <!-- Text Formatting -->
                                <div class="flex items-center gap-1 pr-2 border-r border-gray-300">
                                    <button type="button"
                                            onclick="document.execCommand('bold', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Bold">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 4h8a4 4 0 014 4 4 4 0 01-4 4H6z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12h9a4 4 0 014 4 4 4 0 01-4 4H6z"></path>
                                        </svg>
                                    </button>
                                    <button type="button"
                                            onclick="document.execCommand('italic', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Italic">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 4h4m0 0l-4 16m4-16h4m-8 16h4"></path>
                                        </svg>
                                    </button>
                                    <button type="button"
                                            onclick="document.execCommand('underline', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Underline">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 4v7a5 5 0 0010 0V4M5 20h14"></path>
                                        </svg>
                                    </button>
                                </div>

                                <!-- Lists -->
                                <div class="flex items-center gap-1 pr-2 border-r border-gray-300">
                                    <button type="button"
                                            onclick="document.execCommand('insertUnorderedList', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Bullet List">
                                        <flux:icon name="list-bullet" class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            onclick="document.execCommand('insertOrderedList', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Numbered List">
                                        <flux:icon name="numbered-list" class="w-4 h-4" />
                                    </button>
                                </div>

                                <!-- Links and Images -->
                                <div class="flex items-center gap-1 pr-2 border-r border-gray-300">
                                    <button type="button"
                                            onclick="const url = prompt('Enter link URL:'); if(url) document.execCommand('createLink', false, url)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Insert Link">
                                        <flux:icon name="link" class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            wire:click="$set('showImageModal', true)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Insert Image">
                                        <flux:icon name="photo" class="w-4 h-4" />
                                    </button>
                                </div>

                                <!-- Alignment -->
                                <div class="flex items-center gap-1">
                                    <button type="button"
                                            onclick="document.execCommand('justifyLeft', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Align Left">
                                        <flux:icon name="bars-3-bottom-left" class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            onclick="document.execCommand('justifyCenter', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Align Center">
                                        <flux:icon name="bars-3" class="w-4 h-4" />
                                    </button>
                                    <button type="button"
                                            onclick="document.execCommand('justifyRight', false, null)"
                                            class="p-1.5 hover:bg-white rounded transition-colors"
                                            title="Align Right">
                                        <flux:icon name="bars-3-bottom-right" class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            <!-- Rich Text Editor -->
                            <div class="relative">
                                <div id="email-editor"
                                     contenteditable="true"
                                     wire:ignore
                                     class="w-full min-h-[350px] px-4 py-3 border border-t-0 border-gray-200 rounded-b-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent bg-white @error('body') border-red-300 bg-red-50 @enderror"
                                     style="font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6;"
                                     x-data="{
                                         content: @entangle('body'),
                                         init() {
                                             this.$el.innerHTML = this.content || 'Hi @{{participant_name}},<br><br>This is a reminder about @{{event_title}} scheduled for @{{event_date}} at @{{event_time}}.<br><br>Best regards,';
                                             this.$el.addEventListener('input', () => {
                                                 this.content = this.$el.innerHTML;
                                             });
                                             this.$watch('content', value => {
                                                 if (this.$el.innerHTML !== value) {
                                                     this.$el.innerHTML = value;
                                                 }
                                             });
                                         }
                                     }">
                                </div>
                            </div>

                            @error('body')
                                <p class="mt-1 text-sm text-red-600 flex items-center gap-1">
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
                    <button wire:click="cancel"
                            class="px-6 py-2.5 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 font-medium transition-all">
                        Cancel
                    </button>
                    <button wire:click="updateTemplate"
                            class="px-6 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg hover:from-indigo-700 hover:to-purple-700 font-medium shadow-md hover:shadow-lg transition-all">
                        <span class="flex items-center gap-2">
                            <flux:icon name="check" class="w-4 h-4" />
                            Update Template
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
                    <p class="text-xs text-gray-600">Click any variable to insert it into the email body</p>

                    <div class="space-y-2">
                        @foreach($availableVariables as $var => $description)
                            <div onclick="insertVariableToEditor('{{ $var }}')"
                                 class="p-3 bg-gradient-to-r from-gray-50 to-slate-50 rounded-lg border border-gray-200 hover:border-indigo-300 hover:from-indigo-50 hover:to-purple-50 transition-all cursor-pointer group">
                                <div class="flex items-start gap-2">
                                    <flux:icon name="hashtag" class="w-4 h-4 text-gray-400 group-hover:text-indigo-600 mt-0.5" />
                                    <div class="flex-1">
                                        <code class="text-xs font-semibold text-indigo-700 block mb-1">@{{ $var }}</code>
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
            </div>
        </div>
    </div>

    <!-- Image Insertion Modal -->
    @if($showImageModal)
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-[9999]" wire:click.self="$set('showImageModal', false)">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Insert Image</h3>
                    <button wire:click="$set('showImageModal', false)"
                            class="p-1 hover:bg-gray-100 rounded-lg transition-colors">
                        <flux:icon name="x-mark" class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Image URL
                        </label>
                        <input type="url"
                               wire:model="imageUrl"
                               placeholder="https://example.com/image.jpg"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        <p class="mt-1 text-xs text-gray-500">Enter the URL of the image you want to insert</p>
                    </div>

                    @if($imageUrl)
                        <div class="border border-gray-200 rounded-lg p-2">
                            <p class="text-xs text-gray-600 mb-2">Preview:</p>
                            <img src="{{ $imageUrl }}" alt="Preview" class="max-w-full h-auto rounded">
                        </div>
                    @endif

                    <div class="flex justify-end gap-2">
                        <button wire:click="$set('showImageModal', false)"
                                class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 font-medium transition-all">
                            Cancel
                        </button>
                        <button onclick="insertImageToEditor('{{ $imageUrl }}')"
                                wire:click="$set('showImageModal', false)"
                                class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 font-medium transition-all">
                            Insert Image
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Loading State -->
    <div wire:loading wire:target="updateTemplate" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 flex items-center gap-3">
            <svg class="animate-spin h-5 w-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="text-gray-700 font-medium">Updating template...</span>
        </div>
    </div>

    <!-- Script for Rich Text Editor -->
    <script>
        function insertImageToEditor(url) {
            if (!url) return;
            const editor = document.getElementById('email-editor');
            editor.focus();
            document.execCommand('insertImage', false, url);

            // Update the Livewire property
            const event = new Event('input', { bubbles: true });
            editor.dispatchEvent(event);
        }

        function insertVariableToEditor(variable) {
            const editor = document.getElementById('email-editor');
            editor.focus();

            // Insert the variable at cursor position
            const selection = window.getSelection();
            const range = selection.getRangeAt(0);
            const textNode = document.createTextNode('{{' + variable + '}}');
            range.insertNode(textNode);

            // Move cursor after the inserted variable
            range.setStartAfter(textNode);
            range.setEndAfter(textNode);
            selection.removeAllRanges();
            selection.addRange(range);

            // Update the Livewire property
            const event = new Event('input', { bubbles: true });
            editor.dispatchEvent(event);
        }
    </script>
</div>