<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EmailTemplateController extends Controller
{
    protected EmailTemplateService $templateService;

    public function __construct(EmailTemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * List all templates with optional filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EmailTemplate::query();

        if ($request->has('type')) {
            $query->ofType($request->input('type'));
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        $templates = $query->orderBy('type')
                          ->orderBy('name')
                          ->paginate($request->input('per_page', 20));

        return response()->json($templates);
    }

    /**
     * Get a specific template.
     */
    public function show(EmailTemplate $template): JsonResponse
    {
        return response()->json([
            'data' => $template->load('createdBy'),
            'variables' => $this->templateService->getVariableDescriptions(),
        ]);
    }

    /**
     * Create a new template.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_keys(EmailTemplate::TYPES))],
            'subject' => 'required|string|max:500',
            'body' => 'required|string',
            'is_active' => 'boolean',
        ]);

        $validation = $this->templateService->validateTemplate($validated);

        if (!$validation['valid']) {
            return response()->json([
                'message' => 'Template validation failed',
                'errors' => $validation['errors'],
            ], 422);
        }

        $validated['created_by'] = Auth::id();
        $template = $this->templateService->createTemplate($validated);

        return response()->json([
            'message' => 'Template created successfully',
            'data' => $template,
        ], 201);
    }

    /**
     * Update an existing template.
     */
    public function update(Request $request, EmailTemplate $template): JsonResponse
    {
        if ($template->is_default) {
            return response()->json([
                'message' => 'Default templates cannot be modified',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'type' => ['sometimes', 'required', Rule::in(array_keys(EmailTemplate::TYPES))],
            'subject' => 'sometimes|required|string|max:500',
            'body' => 'sometimes|required|string',
            'is_active' => 'sometimes|boolean',
        ]);

        if (isset($validated['subject']) || isset($validated['body'])) {
            $validation = $this->templateService->validateTemplate($validated);

            if (!$validation['valid']) {
                return response()->json([
                    'message' => 'Template validation failed',
                    'errors' => $validation['errors'],
                ], 422);
            }
        }

        $template = $this->templateService->updateTemplate($template, $validated);

        return response()->json([
            'message' => 'Template updated successfully',
            'data' => $template,
        ]);
    }

    /**
     * Delete a template.
     */
    public function destroy(EmailTemplate $template): JsonResponse
    {
        if ($template->is_default) {
            return response()->json([
                'message' => 'Default templates cannot be deleted',
            ], 403);
        }

        $template->delete();

        return response()->json([
            'message' => 'Template deleted successfully',
        ]);
    }

    /**
     * Clone an existing template.
     */
    public function clone(EmailTemplate $template): JsonResponse
    {
        $newName = request()->input('name', $template->name . ' (Copy)');
        $cloned = $this->templateService->cloneTemplate($template, $newName);

        return response()->json([
            'message' => 'Template cloned successfully',
            'data' => $cloned,
        ], 201);
    }

    /**
     * Preview a template with sample data or specific event.
     */
    public function preview(Request $request, EmailTemplate $template): JsonResponse
    {
        $mockData = $request->input('variables', []);

        if ($request->has('event_id')) {
            $event = Event::findOrFail($request->input('event_id'));
            $client = $event->clients()->first();

            if ($client) {
                $rendered = $this->templateService->renderTemplate($template, $event, $client, $mockData);
            } else {
                $rendered = $this->templateService->previewTemplate($template, $mockData);
            }
        } else {
            $rendered = $this->templateService->previewTemplate($template, $mockData);
        }

        return response()->json([
            'preview' => $rendered,
            'template' => $template,
        ]);
    }

    /**
     * Send a test email using the template.
     */
    public function sendTest(Request $request, EmailTemplate $template): JsonResponse
    {
        $validated = $request->validate([
            'recipient_email' => 'required|email',
            'event_id' => 'sometimes|exists:events,id',
        ]);

        $event = null;
        if (isset($validated['event_id'])) {
            $event = Event::find($validated['event_id']);
        }

        $success = $this->templateService->sendTestEmail(
            $template,
            $validated['recipient_email'],
            $event
        );

        if ($success) {
            return response()->json([
                'message' => 'Test email sent successfully',
            ]);
        } else {
            return response()->json([
                'message' => 'Failed to send test email',
            ], 500);
        }
    }

    /**
     * Get available variables for templates.
     */
    public function variables(): JsonResponse
    {
        return response()->json([
            'variables' => $this->templateService->getVariableDescriptions(),
            'list' => $this->templateService->getAvailableVariables(),
        ]);
    }

    /**
     * Get template types.
     */
    public function types(): JsonResponse
    {
        return response()->json([
            'types' => EmailTemplate::TYPES,
        ]);
    }

    /**
     * Toggle template active status.
     */
    public function toggleStatus(EmailTemplate $template): JsonResponse
    {
        if ($template->is_default) {
            return response()->json([
                'message' => 'Default templates cannot be deactivated',
            ], 403);
        }

        if ($template->is_active) {
            $this->templateService->deactivateTemplate($template);
            $message = 'Template deactivated successfully';
        } else {
            $this->templateService->activateTemplate($template);
            $message = 'Template activated successfully';
        }

        return response()->json([
            'message' => $message,
            'data' => $template->fresh(),
        ]);
    }

    /**
     * Get template by type.
     */
    public function getByType(string $type): JsonResponse
    {
        if (!array_key_exists($type, EmailTemplate::TYPES)) {
            return response()->json([
                'message' => 'Invalid template type',
            ], 400);
        }

        $template = $this->templateService->getTemplateForType($type);

        return response()->json([
            'data' => $template,
        ]);
    }
}