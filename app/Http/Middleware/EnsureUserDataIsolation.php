<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserDataIsolation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Ensure user is authenticated for API requests
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // Get the authenticated user
        $user = Auth::user();

        // For routes that include resource IDs, verify ownership
        if ($request->route('event')) {
            $event = \App\Models\Event::find($request->route('event'));
            if (!$event || $event->user_id !== $user->id) {
                return response()->json(['message' => 'Event not found.'], 404);
            }
        }

        if ($request->route('client')) {
            $client = \App\Models\Client::find($request->route('client'));
            if (!$client || $client->user_id !== $user->id) {
                return response()->json(['message' => 'Client not found.'], 404);
            }
        }

        if ($request->route('email_job')) {
            $emailJob = \App\Models\EmailJob::find($request->route('email_job'));
            if (!$emailJob || $emailJob->user_id !== $user->id) {
                return response()->json(['message' => 'Email job not found.'], 404);
            }
        }

        if ($request->route('email_log')) {
            $emailLog = \App\Models\EmailLog::find($request->route('email_log'));
            if (!$emailLog || $emailLog->user_id !== $user->id) {
                return response()->json(['message' => 'Email log not found.'], 404);
            }
        }

        if ($request->route('template')) {
            $template = \App\Models\EmailTemplate::withoutGlobalScope('user')
                ->find($request->route('template'));
            if ($template && $template->user_id !== $user->id) {
                return response()->json(['message' => 'Template not found.'], 404);
            }
        }

        // For POST/PUT requests, automatically add user_id to request data
        if ($request->isMethod('post') || $request->isMethod('put') || $request->isMethod('patch')) {
            $request->merge(['user_id' => $user->id]);
        }

        return $next($request);
    }
}
