<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Event;
use Illuminate\Support\Facades\DB;

class ParticipantService
{
    public function __construct(
        private EventService $eventService
    ) {}

    /**
     * Register a client for an event.
     */
    public function registerClient(Event $event, array $data): Client
    {
        return DB::transaction(function () use ($event, $data) {
            // Create the client
            $client = Client::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'event_id' => $event->id,
                'registration_date' => now(),
                'attendance_status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            // Schedule email campaigns
            $this->eventService->scheduleClientEmails($client);

            // Log the registration
            $event->logActivity('client_registered', [
                'client_id' => $client->id,
                'client_name' => $client->name,
                'client_email' => $client->email,
                'registered_by' => auth()->id(),
            ]);

            return $client;
        });
    }

    /**
     * Check if email is already registered for event.
     */
    public function isEmailRegistered(Event $event, string $email): bool
    {
        return $event->clients()
            ->where('email', $email)
            ->exists();
    }

    /**
     * Check if event can accept more registrations.
     */
    public function canRegister(Event $event): array
    {
        // Check event status
        if ($event->status === 'cancelled') {
            return [
                'allowed' => false,
                'reason' => 'This event has been cancelled.',
            ];
        }

        if ($event->status === 'completed') {
            return [
                'allowed' => false,
                'reason' => 'This event has already taken place.',
            ];
        }

        // Check capacity
        if (! $this->eventService->hasCapacity($event)) {
            return [
                'allowed' => false,
                'reason' => 'This event is at full capacity.',
            ];
        }

        // Check if event date has passed
        if ($event->event_date->isPast()) {
            return [
                'allowed' => false,
                'reason' => 'Registration has closed for this event.',
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    /**
     * Update client attendance status.
     */
    public function updateAttendance(Client $client, string $status): void
    {
        DB::transaction(function () use ($client, $status) {
            $oldStatus = $client->attendance_status;

            if ($status === 'attended') {
                $client->markAsAttended();
            } elseif ($status === 'did_not_attend') {
                $client->markAsDidNotAttend();
            }

            // Mark event attendance as updated if this is the first attendance change
            $event = $client->event;
            if (!$event->attendance_updated) {
                $event->update([
                    'attendance_updated' => true,
                    'attendance_updated_at' => now(),
                    'attendance_recorded_at' => now(),
                ]);
            }

            // Log the change
            $event->logActivity('attendance_updated', [
                'client_id' => $client->id,
                'client_name' => $client->name,
                'from_status' => $oldStatus,
                'to_status' => $status,
                'updated_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Bulk update attendance for multiple clients.
     */
    public function bulkUpdateAttendance(Event $event, array $attendanceData): void
    {
        DB::transaction(function () use ($event, $attendanceData) {
            $event->updateAttendance($attendanceData);

            // Process post-event emails
            $this->eventService->processPostEventEmails($event);

            // Log the bulk update
            $event->logActivity('bulk_attendance_updated', [
                'attended_count' => count($attendanceData['attended'] ?? []),
                'did_not_attend_count' => count($attendanceData['did_not_attend'] ?? []),
                'updated_by' => auth()->id(),
            ]);
        });
    }

    /**
     * Remove a client from an event.
     */
    public function removeClient(Client $client, ?string $reason = null): void
    {
        DB::transaction(function () use ($client, $reason) {
            // Cancel pending emails
            $client->cancelPendingEmails();

            // Delete email logs associated with the client
            $client->emailLogs()->delete();

            // Log the removal
            $client->event->logActivity('client_removed', [
                'client_id' => $client->id,
                'client_name' => $client->name,
                'client_email' => $client->email,
                'reason' => $reason,
                'removed_by' => auth()->id(),
            ]);

            // Soft delete the client
            $client->delete();
        });
    }

    /**
     * Get participants with email status.
     */
    public function getParticipantsWithEmailStatus(Event $event)
    {
        return $event->clients()
            ->withCount([
                'emailJobs as emails_sent' => function ($query) {
                    $query->where('status', 'sent');
                },
                'emailJobs as emails_pending' => function ($query) {
                    $query->where('status', 'pending');
                },
            ])
            ->orderBy('registration_date', 'desc')
            ->get();
    }

    /**
     * Export participants to CSV.
     */
    public function exportToCsv(Event $event): string
    {
        $clients = $event->clients()->orderBy('name')->get();

        $csv = "Name,Email,Registration Date,Attendance Status,Notes\n";

        foreach ($clients as $client) {
            $csv .= sprintf(
                '"%s","%s","%s","%s","%s"'."\n",
                str_replace('"', '""', $client->name),
                $client->email,
                $client->registration_date->format('Y-m-d H:i:s'),
                $client->attendance_status,
                str_replace('"', '""', $client->notes ?? '')
            );
        }

        return $csv;
    }
}
