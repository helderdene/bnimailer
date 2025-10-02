<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use App\Models\EmailTemplateDefault;
use App\Services\EmailTemplateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    protected EmailTemplateService $templateService;

    public function __construct(EmailTemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $user = Auth::user();
        $templates = $this->templateService->getAllTemplatesForUser($user);

        return response()->json([
            'data' => $templates,
            'message' => 'Templates retrieved successfully'
        ]);
    }

    /**
     * Get all available template types.
     */
    public function types(): JsonResponse
    {
        $types = EmailTemplateDefault::getTypes();

        return response()->json([
            'data' => $types,
            'message' => 'Template types retrieved successfully'
        ]);
    }

    /**
     * Get a specific template by type.
     */
    public function getByType(string $type): JsonResponse
    {
        $user = Auth::user();
        $template = $this->templateService->getTemplateForUser($type, $user);

        if (!$template) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        return response()->json([
            'data' => [
                'is_custom' => $template instanceof EmailTemplate,
                'template' => $template
            ],
            'message' => 'Template retrieved successfully'
        ]);
    }

    /**
     * Customize a template for the user.
     */
    public function customize(Request $request, string $type): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'subject' => 'required|string|max:500',
            'body' => 'required|string',
            'is_active' => 'nullable|boolean'
        ]);

        $user = Auth::user();

        try {
            $template = $this->templateService->customizeTemplate($type, $user, $validated);

            return response()->json([
                'data' => $template,
                'message' => 'Template customized successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Reset a template to default.
     */
    public function resetToDefault(string $type): JsonResponse
    {
        $user = Auth::user();
        $this->templateService->resetToDefault($type, $user);

        return response()->json([
            'message' => 'Template reset to default successfully'
        ]);
    }

    /**
     * Preview a template with sample data.
     */
    public function preview(Request $request, string $type): JsonResponse
    {
        $user = Auth::user();
        $template = $this->templateService->getTemplateForUser($type, $user);

        if (!$template) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        $mockData = $request->input('data', []);
        $preview = $this->templateService->previewTemplate($template, $mockData);

        return response()->json([
            'data' => $preview,
            'message' => 'Template preview generated successfully'
        ]);
    }

    /**
     * Validate template syntax.
     */
    public function validate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => 'nullable|string',
            'body' => 'nullable|string'
        ]);

        $validation = $this->templateService->validateTemplate($validated);

        return response()->json([
            'valid' => $validation['valid'],
            'errors' => $validation['errors'],
            'message' => $validation['valid'] ? 'Template is valid' : 'Template has errors'
        ]);
    }

    /**
     * Get available variables for templates.
     */
    public function variables(string $type = null): JsonResponse
    {
        $variables = $this->templateService->getVariableDescriptions();

        return response()->json([
            'data' => $variables,
            'message' => 'Template variables retrieved successfully'
        ]);
    }

    /**
     * Clone a template.
     */
    public function clone(Request $request, int $templateId): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $user = Auth::user();

        // Find the template to clone
        $sourceTemplate = EmailTemplate::withoutGlobalScope('user')->find($templateId);

        if (!$sourceTemplate || $sourceTemplate->user_id !== $user->id) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        $clonedTemplate = $this->templateService->cloneTemplate($sourceTemplate, $validated['name']);

        return response()->json([
            'data' => $clonedTemplate,
            'message' => 'Template cloned successfully'
        ]);
    }

    /**
     * Toggle template active status.
     */
    public function toggleStatus(int $templateId): JsonResponse
    {
        $user = Auth::user();

        // Find the template
        $template = EmailTemplate::withoutGlobalScope('user')->find($templateId);

        if (!$template || $template->user_id !== $user->id) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        $template = $this->templateService->toggleTemplateStatus($template);

        return response()->json([
            'data' => $template,
            'message' => 'Template status updated successfully'
        ]);
    }

    /**
     * Send a test email using a template.
     */
    public function sendTest(Request $request, string $type): JsonResponse
    {
        $validated = $request->validate([
            'recipient_email' => 'required|email',
            'event_id' => 'nullable|exists:events,id'
        ]);

        $user = Auth::user();
        $template = $this->templateService->getTemplateForUser($type, $user);

        if (!$template) {
            return response()->json([
                'message' => 'Template not found'
            ], 404);
        }

        $event = null;
        if ($validated['event_id']) {
            $event = \App\Models\Event::find($validated['event_id']);
            if (!$event || $event->user_id !== $user->id) {
                return response()->json([
                    'message' => 'Event not found'
                ], 404);
            }
        }

        $success = $this->templateService->sendTestEmail(
            $template,
            $validated['recipient_email'],
            $event
        );

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Test email sent successfully' : 'Failed to send test email'
        ], $success ? 200 : 500);
    }
}