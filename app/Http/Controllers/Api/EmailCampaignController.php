<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmailCampaign;
use App\Models\Client;
use App\Services\EmailCampaignService;
use App\Mail\ReminderEmail;
use App\Mail\AttendanceThankYouEmail;
use App\Mail\AttendanceMissedEmail;
use App\Mail\FollowUpEmail;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class EmailCampaignController extends Controller
{
    public function __construct(
        protected EmailCampaignService $campaignService
    ) {}

    /**
     * Display a listing of email campaigns.
     */
    public function index(Request $request): JsonResponse
    {
        $query = EmailCampaign::with('event');

        // Apply filters
        if ($request->has('event_id')) {
            $query->where('event_id', $request->event_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('campaign_type')) {
            $query->where('campaign_type', $request->campaign_type);
        }

        if ($request->has('date_from')) {
            $query->where('scheduled_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->where('scheduled_at', '<=', $request->date_to);
        }

        $perPage = $request->get('per_page', 25);
        $campaigns = $query->orderBy('scheduled_at', 'desc')->paginate($perPage);

        // Add email statistics to each campaign
        $campaigns->through(function ($campaign) {
            $stats = $campaign->getStatistics();
            return array_merge($campaign->toArray(), [
                'email_count' => $stats['total'],
                'emails_sent' => $stats['sent'],
            ]);
        });

        return response()->json($campaigns);
    }

    /**
     * Process a scheduled campaign manually.
     */
    public function process(EmailCampaign $campaign): JsonResponse
    {
        // Check if campaign can be processed
        if (!in_array($campaign->status, ['scheduled', 'failed'])) {
            return response()->json([
                'message' => 'Campaign already processed or in processing',
            ], 409);
        }

        // Count pending emails before processing
        $emailsQueued = $campaign->emailLogs()->pending()->count();

        // Process the campaign
        DB::transaction(function () use ($campaign) {
            $this->campaignService->processCampaign($campaign);
        });

        return response()->json([
            'message' => 'Campaign processing initiated',
            'campaign_id' => $campaign->id,
            'emails_queued' => $emailsQueued,
        ]);
    }

    /**
     * Preview email content for a campaign.
     */
    public function preview(Request $request, EmailCampaign $campaign): JsonResponse
    {
        $campaign->load('event');

        // Get a sample client or specific client
        $client = null;
        if ($request->has('client_id')) {
            $client = Client::find($request->client_id);
        }

        if (!$client) {
            $client = $campaign->event->clients()->first();
        }

        if (!$client) {
            // Create a sample client for preview
            $client = new Client([
                'name' => 'John Doe',
                'email' => 'preview@example.com',
            ]);
        }

        // Generate preview based on campaign type
        $mailable = $this->generateMailableForPreview($campaign, $client);

        if (!$mailable) {
            return response()->json([
                'error' => 'Unable to generate preview for this campaign type',
            ], 400);
        }

        $html = $mailable->render();

        return response()->json([
            'campaign_id' => $campaign->id,
            'campaign_type' => $campaign->campaign_type,
            'preview' => [
                'subject' => $mailable->envelope()->subject,
                'html_content' => $html,
                'text_content' => strip_tags($html),
                'recipient_count' => $campaign->event->clients()->count(),
            ],
        ]);
    }

    /**
     * Cancel/delete a scheduled campaign.
     */
    public function destroy(EmailCampaign $campaign): JsonResponse
    {
        // Check if campaign can be cancelled
        if (!in_array($campaign->status, ['scheduled'])) {
            return response()->json([
                'message' => 'Campaign already processed or processing',
            ], 409);
        }

        // Cancel the campaign and all pending emails
        DB::transaction(function () use ($campaign) {
            $campaign->cancel();
        });

        return response()->json([
            'message' => 'Campaign cancelled successfully',
            'campaign_id' => $campaign->id,
        ]);
    }

    /**
     * Generate mailable for preview.
     */
    protected function generateMailableForPreview(EmailCampaign $campaign, Client $client)
    {
        $event = $campaign->event;

        return match ($campaign->campaign_type) {
            'reminder_5day' => new ReminderEmail($client, $event, '5-day'),
            'reminder_1day' => new ReminderEmail($client, $event, '1-day'),
            'attendance_based' => $client->attendance_status === 'attended'
                ? new AttendanceThankYouEmail($client, $event)
                : new AttendanceMissedEmail($client, $event),
            'follow_up' => new FollowUpEmail($client, $event, null, 'preview_tracking'),
            default => null,
        };
    }
}
