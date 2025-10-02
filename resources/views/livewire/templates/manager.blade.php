<?php

use App\Models\EmailTemplate;
use App\Models\EmailTemplateDefault;
use App\Services\EmailTemplateService;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

new class extends Component {
    use WithPagination;

    public $showPreviewModal = false;
    public $templateBeingPreviewed = null;
    public $previewContent = [];
    public $search = '';
    public $filterType = '';
    public $filterStatus = '';
    public $showDefaultTemplates = false;


    public function mount()
    {
        $this->filterStatus = 'active';
    }

    public function with(): array
    {
        $query = EmailTemplate::query()
            ->when($this->search, fn($q) => $q->where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('subject', 'like', '%' . $this->search . '%');
            }))
            ->when($this->filterType, fn($q) => $q->where('type', $this->filterType))
            ->when($this->filterStatus === 'active', fn($q) => $q->where('is_active', true))
            ->when($this->filterStatus === 'inactive', fn($q) => $q->where('is_active', false))
            ->orderBy('type')
            ->orderBy('name');

        $defaultQuery = EmailTemplateDefault::query()
            ->when($this->search, fn($q) => $q->where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('subject', 'like', '%' . $this->search . '%');
            }))
            ->when($this->filterType, fn($q) => $q->where('type', $this->filterType))
            ->orderBy('type');

        return [
            'templates' => $query->paginate(10),
            'defaultTemplates' => $defaultQuery->get(),
            'types' => EmailTemplate::TYPES,
            'availableVariables' => (new EmailTemplateService())->getVariableDescriptions(),
        ];
    }

    public function copyDefaultTemplate($defaultTemplateId)
    {
        try {
            $defaultTemplate = EmailTemplateDefault::find($defaultTemplateId);
            if (!$defaultTemplate) {
                session()->flash('error', 'Default template not found');
                return;
            }

            // Check if user already has a template of this type
            $existingTemplate = EmailTemplate::where('type', $defaultTemplate->type)
                ->where('user_id', Auth::id())
                ->first();

            if ($existingTemplate) {
                session()->flash('error', 'You already have a custom template for this type (' . $existingTemplate->name . '). Delete it first to copy the default template.');
                return;
            }

            EmailTemplate::createFromDefault($defaultTemplate, Auth::id());
            session()->flash('message', 'Default template copied to your templates!');
        } catch (\Exception $e) {
            session()->flash('error', 'Error copying template: ' . $e->getMessage());
        }
    }

    public function hasUserTemplate($type)
    {
        return EmailTemplate::where('type', $type)
            ->where('user_id', Auth::id())
            ->exists();
    }



    public function previewTemplate($templateId)
    {
        try {
            $template = EmailTemplate::find($templateId);
            if (!$template) {
                $this->dispatch('error', 'Template not found');
                return;
            }

            $service = new EmailTemplateService();
            $this->templateBeingPreviewed = $template;
            $this->previewContent = $service->previewTemplate($template);
            $this->showPreviewModal = true;
        } catch (\Exception $e) {
            $this->dispatch('error', 'Error loading preview: ' . $e->getMessage());
        }
    }

    public function previewDefaultTemplate($templateId)
    {
        try {
            $template = EmailTemplateDefault::find($templateId);
            if (!$template) {
                $this->dispatch('error', 'Template not found');
                return;
            }

            $service = new EmailTemplateService();
            $this->templateBeingPreviewed = $template;
            $this->previewContent = $service->previewTemplate($template);
            $this->showPreviewModal = true;
        } catch (\Exception $e) {
            $this->dispatch('error', 'Error loading preview: ' . $e->getMessage());
        }
    }

    public function cloneTemplate($templateId)
    {
        $template = EmailTemplate::find($templateId);
        if (!$template) {
            $this->dispatch('error', 'Template not found');
            return;
        }

        $service = new EmailTemplateService();
        $newName = $template->name . ' (Copy)';
        $service->cloneTemplate($template, $newName);

        $this->dispatch('template-cloned', 'Template cloned successfully!');
    }

    public function toggleTemplateStatus($templateId)
    {
        $template = EmailTemplate::find($templateId);
        if (!$template) {
            $this->dispatch('error', 'Template not found');
            return;
        }

        if ($template->is_default) {
            $this->dispatch('error', 'Default templates cannot be deactivated.');
            return;
        }

        $service = new EmailTemplateService();

        if ($template->is_active) {
            $service->deactivateTemplate($template);
            $this->dispatch('template-deactivated', 'Template deactivated.');
        } else {
            $service->activateTemplate($template);
            $this->dispatch('template-activated', 'Template activated.');
        }
    }

    public function deleteTemplate($templateId)
    {
        $template = EmailTemplate::find($templateId);
        if (!$template) {
            $this->dispatch('error', 'Template not found');
            return;
        }

        if ($template->is_default) {
            $this->dispatch('error', 'Default templates cannot be deleted.');
            return;
        }

        $template->delete();
        $this->dispatch('template-deleted', 'Template deleted successfully!');
    }


    public function sendTestEmail($templateId)
    {
        try {
            $template = EmailTemplate::find($templateId);
            if (!$template) {
                $this->dispatch('error', 'Template not found');
                return;
            }

            $service = new EmailTemplateService();
            $result = $service->sendTestEmail($template, Auth::user()->email);

            if ($result) {
                $this->dispatch('test-sent', 'Test email sent to ' . Auth::user()->email);
            } else {
                $this->dispatch('error', 'Failed to send test email.');
            }
        } catch (\Exception $e) {
            $this->dispatch('error', 'Error sending test email: ' . $e->getMessage());
        }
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

        .modern-card:hover {
            transform: translateY(-2px);
            box-shadow:
                0 4px 6px rgba(0, 0, 0, 0.07),
                0 10px 20px rgba(0, 0, 0, 0.1);
        }

        /* Table Styles */
        .template-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .template-table thead {
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
        }

        .template-table th {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
        }

        .template-table tbody tr {
            transition: all 0.2s ease;
            border-bottom: 1px solid #f1f5f9;
        }

        .template-table tbody tr:hover {
            background: #fafbfc;
        }

        .template-table td {
            padding: 14px 16px;
            font-size: 14px;
        }

        /* Status Badge */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge-active {
            background: rgba(16, 185, 129, 0.1);
            color: #047857;
        }

        .status-badge-inactive {
            background: rgba(107, 114, 128, 0.1);
            color: #4b5563;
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

        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
    </style>

    <!-- Flash Messages -->
    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg flex items-center gap-3 animate-slide-up">
            <flux:icon name="check-circle" class="w-5 h-5 text-green-600" />
            <span>{{ session('message') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-center gap-3 animate-slide-up">
            <flux:icon name="exclamation-circle" class="w-5 h-5 text-red-600" />
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Page Header -->
    <div class="mb-6 animate-slide-up">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Email Templates
                </h1>
                <p class="text-gray-500 mt-1 text-sm">Manage and customize your email communication templates</p>
            </div>
            <a href="{{ route('templates.create') }}"
               class="px-4 py-2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white font-medium rounded-lg hover:from-indigo-700 hover:to-purple-700 transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-2 text-sm">
                <flux:icon name="plus" class="w-4 h-4" />
                Create Template
            </a>
        </div>
    </div>

    <!-- Default Templates Section -->
    @if(count($defaultTemplates) > 0)
        <div class="modern-card animate-slide-up mb-6">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-blue-100 rounded-lg">
                        <flux:icon name="sparkles" class="w-5 h-5 text-blue-600" />
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Default Templates</h2>
                        <p class="text-sm text-gray-500">Pre-built templates ready to use - copy to customize</p>
                    </div>
                </div>
                <button wire:click="$toggle('showDefaultTemplates')"
                        class="px-3 py-1.5 text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors">
                    {{ $showDefaultTemplates ? 'Hide' : 'Show' }}
                    <flux:icon name="{{ $showDefaultTemplates ? 'chevron-up' : 'chevron-down' }}" class="w-4 h-4 inline ml-1" />
                </button>
            </div>

            @if($showDefaultTemplates)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($defaultTemplates as $defaultTemplate)
                        <div class="border border-gray-200 rounded-lg p-4 hover:border-indigo-300 hover:shadow-md transition-all">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-500 flex items-center justify-center text-white font-bold text-xs">
                                        {{ substr($defaultTemplate->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-gray-900 text-sm">{{ $defaultTemplate->name }}</h3>
                                        <span class="text-xs text-gray-500">{{ $types[$defaultTemplate->type] ?? $defaultTemplate->type }}</span>
                                    </div>
                                </div>
                            </div>
                            <p class="text-xs text-gray-600 mb-3 line-clamp-2">{{ $defaultTemplate->description }}</p>
                            <div class="flex items-center gap-2">
                                <button wire:click="previewDefaultTemplate({{ $defaultTemplate->id }})"
                                        class="px-3 py-1.5 border border-gray-300 text-gray-700 text-xs font-medium rounded-lg hover:bg-gray-50 transition-colors flex items-center justify-center gap-1">
                                    <flux:icon name="eye" class="w-3 h-3" />
                                    Preview
                                </button>
                                @if($this->hasUserTemplate($defaultTemplate->type))
                                    <div class="flex-1 px-3 py-1.5 bg-gray-100 text-gray-500 text-xs font-medium rounded-lg flex items-center justify-center gap-1 cursor-not-allowed">
                                        <flux:icon name="check" class="w-3 h-3" />
                                        Already Copied
                                    </div>
                                @else
                                    <button wire:click="copyDefaultTemplate({{ $defaultTemplate->id }})"
                                            class="flex-1 px-3 py-1.5 bg-indigo-600 text-white text-xs font-medium rounded-lg hover:bg-indigo-700 transition-colors flex items-center justify-center gap-1">
                                        <flux:icon name="document-duplicate" class="w-3 h-3" />
                                        Copy
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Card -->
    <div class="modern-card animate-slide-up" style="animation-delay: 0.1s;">
        <!-- Section Header -->
        <div class="flex items-center gap-3 mb-6">
            <div class="p-2 bg-indigo-100 rounded-lg">
                <flux:icon name="folder" class="w-5 h-5 text-indigo-600" />
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">My Templates</h2>
                <p class="text-sm text-gray-500">Your customized email templates</p>
            </div>
        </div>

        <!-- Filters Section -->
        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <div class="flex-1 relative">
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="Search templates..."
                       class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <div class="absolute left-3 top-2.5">
                    <flux:icon name="magnifying-glass" class="w-4 h-4 text-gray-400" />
                </div>
            </div>

            <select wire:model.live="filterType"
                    class="px-4 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                <option value="">All Types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button wire:click="$set('filterStatus', '')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == '' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    All
                </button>
                <button wire:click="$set('filterStatus', 'active')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'active' ? 'bg-emerald-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Active
                </button>
                <button wire:click="$set('filterStatus', 'inactive')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition-all {{ $filterStatus == 'inactive' ? 'bg-gray-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' }}">
                    Inactive
                </button>
            </div>
        </div>

        <!-- Templates Table -->
        <div class="overflow-x-auto">
            <table class="template-table w-full">
                <thead>
                    <tr>
                        <th class="text-left">Template Details</th>
                        <th class="text-left">Type</th>
                        <th class="text-left">Subject</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($templates as $template)
                        <tr wire:key="template-{{ $template->id }}">
                            <td>
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-sm">
                                        {{ substr($template->name, 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="font-semibold text-gray-900">
                                            {{ $template->name }}
                                        </div>
                                        @if($template->is_default)
                                            <span class="inline-block mt-1 text-xs font-medium bg-gray-100 text-gray-600 px-2 py-0.5 rounded">
                                                Default Template
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <flux:icon name="tag" class="w-4 h-4 text-gray-400" />
                                    <span class="text-sm font-medium text-gray-700">{{ $types[$template->type] ?? $template->type }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="text-sm text-gray-600 max-w-xs truncate">
                                    {{ $template->subject }}
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="status-badge {{ $template->is_active ? 'status-badge-active' : 'status-badge-inactive' }}">
                                    <div class="w-1.5 h-1.5 rounded-full {{ $template->is_active ? 'bg-emerald-500' : 'bg-gray-500' }}"></div>
                                    {{ $template->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <span wire:click="previewTemplate({{ $template->id }})"
                                          class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors inline-block cursor-pointer"
                                          title="Preview">
                                        <flux:icon name="eye" class="w-4 h-4" />
                                    </span>
                                    <span wire:click="sendTestEmail({{ $template->id }})"
                                          class="p-1.5 text-gray-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors inline-block cursor-pointer"
                                          title="Send Test">
                                        <flux:icon name="paper-airplane" class="w-4 h-4" />
                                    </span>
                                    @if(!$template->is_default)
                                        <a href="{{ route('templates.edit', $template->id) }}"
                                           class="p-1.5 text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors inline-block"
                                           title="Edit">
                                            <flux:icon name="pencil" class="w-4 h-4" />
                                        </a>
                                        <span wire:click="cloneTemplate({{ $template->id }})"
                                              class="p-1.5 text-gray-500 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition-colors inline-block cursor-pointer"
                                              title="Clone">
                                            <flux:icon name="document-duplicate" class="w-4 h-4" />
                                        </span>
                                        <span wire:click="toggleTemplateStatus({{ $template->id }})"
                                              class="p-1.5 text-gray-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors inline-block cursor-pointer"
                                              title="{{ $template->is_active ? 'Deactivate' : 'Activate' }}">
                                            <flux:icon name="{{ $template->is_active ? 'pause' : 'play' }}" class="w-4 h-4" />
                                        </span>
                                        <span wire:click="deleteTemplate({{ $template->id }})"
                                              wire:confirm="Are you sure you want to delete this template?"
                                              class="p-1.5 text-gray-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors inline-block cursor-pointer"
                                              title="Delete">
                                            <flux:icon name="trash" class="w-4 h-4" />
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-12">
                                <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                                    <flux:icon name="envelope" class="w-8 h-8 text-gray-400" />
                                </div>
                                <p class="text-gray-500 mb-4">No templates found</p>
                                <a href="{{ route('templates.create') }}"
                                   class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium">
                                    <flux:icon name="plus" class="w-4 h-4" />
                                    Create First Template
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($templates->hasPages())
            <div class="mt-6 pt-6 border-t border-gray-200">
                {{ $templates->links() }}
            </div>
        @endif
    </div>


    <!-- Preview Modal -->
    @if($showPreviewModal)
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm flex items-center justify-center z-[9999] animate-fade-in">
            <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[90vh] overflow-hidden animate-slide-up relative z-[10000]">
                @if($templateBeingPreviewed)
                    <!-- Modal Header -->
                    <div class="px-8 py-6 border-b border-gray-100 bg-gradient-to-r from-blue-50 to-indigo-50">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900">
                                    Template Preview
                                </h3>
                                <p class="text-sm text-gray-600 mt-1">
                                    {{ $templateBeingPreviewed->name }} - {{ $templateBeingPreviewed->type_name }}
                                </p>
                            </div>
                            <button wire:click="$set('showPreviewModal', false)"
                                    class="p-2 hover:bg-white/50 rounded-lg transition-colors">
                                <flux:icon name="x-mark" class="w-5 h-5 text-gray-500" />
                            </button>
                        </div>
                    </div>

                    <!-- Modal Body -->
                    <div class="px-8 py-6 overflow-y-auto max-h-[calc(90vh-140px)]">
                        <div class="space-y-6">
                            <!-- Subject Preview -->
                            <div>
                                <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 mb-3">
                                    <flux:icon name="envelope" class="w-4 h-4 text-gray-500" />
                                    Email Subject
                                </label>
                                <div class="p-4 bg-gradient-to-r from-gray-50 to-slate-50 rounded-lg border border-gray-200">
                                    <p class="text-gray-800 font-medium">
                                        {{ $previewContent['subject'] ?? '' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Body Preview -->
                            <div>
                                <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 mb-3">
                                    <flux:icon name="document-text" class="w-4 h-4 text-gray-500" />
                                    Email Body
                                </label>
                                <div class="p-6 bg-white rounded-lg border border-gray-200 shadow-inner">
                                    <div class="prose prose-sm max-w-none prose-gray">
                                        {!! $previewContent['body'] ?? '' !!}
                                    </div>
                                </div>
                            </div>

                            <!-- Template Info -->
                            <div class="grid grid-cols-2 gap-4 p-4 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Type</p>
                                    <p class="text-sm font-semibold text-gray-900 mt-1">
                                        {{ $templateBeingPreviewed->type_name }}
                                    </p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Status</p>
                                    <p class="text-sm font-semibold mt-1">
                                        <span class="inline-flex items-center gap-1 {{ $templateBeingPreviewed->is_active ? 'text-emerald-700' : 'text-gray-600' }}">
                                            <div class="w-2 h-2 rounded-full {{ $templateBeingPreviewed->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></div>
                                            {{ $templateBeingPreviewed->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="px-8 py-4 border-t border-gray-100 bg-gray-50/50">
                        <div class="flex items-center justify-between">
                            <button wire:click="sendTestEmail({{ $templateBeingPreviewed->id }})"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 font-medium transition-all">
                                <flux:icon name="paper-airplane" class="w-4 h-4" />
                                Send Test Email
                            </button>
                            <button wire:click="$set('showPreviewModal', false)"
                                    class="px-6 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 font-medium transition-all">
                                Close
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>