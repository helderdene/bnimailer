<?php

use App\Mail\ReminderEmail;
use App\Mail\AttendanceThankYouEmail;
use App\Mail\AttendanceMissedEmail;
use App\Mail\FollowUpEmail;
use App\Models\Client;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('reminder email template renders without errors', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();

    $mailable5Day = new ReminderEmail($client, $event, '5-day');
    $html5Day = $mailable5Day->render();

    expect($html5Day)->toContain('Event Reminder')
        ->and($html5Day)->toContain($client->name)
        ->and($html5Day)->toContain($event->name)
        ->and($html5Day)->toContain('5 days');

    $mailable1Day = new ReminderEmail($client, $event, '1-day');
    $html1Day = $mailable1Day->render();

    expect($html1Day)->toContain('Tomorrow is the day');
});

test('attendance thank you email template renders without errors', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();

    $mailable = new AttendanceThankYouEmail($client, $event);
    $html = $mailable->render();

    expect($html)->toContain('Thank You for Attending')
        ->and($html)->toContain($client->name)
        ->and($html)->toContain($event->name);
});

test('attendance missed email template renders without errors', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();

    $mailable = new AttendanceMissedEmail($client, $event);
    $html = $mailable->render();

    expect($html)->toContain('We Missed You')
        ->and($html)->toContain($client->name)
        ->and($html)->toContain($event->name);
});

test('follow up email template renders without errors', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();
    $nextEvent = Event::factory()->create([
        'event_date' => now()->addWeek(),
    ]);

    $mailable = new FollowUpEmail($client, $event, $nextEvent, 'test_tracking_123');
    $html = $mailable->render();

    expect($html)->toContain('Follow-up')
        ->and($html)->toContain($client->name)
        ->and($html)->toContain($event->name)
        ->and($html)->toContain($nextEvent->name)
        ->and($html)->toContain('test_tracking_123');
});

test('follow up email template renders with unsubscribe link', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();

    $mailable = new FollowUpEmail($client, $event, null, 'tracking_456');
    $mailable->withUnsubscribeLink();
    $html = $mailable->render();

    expect($html)->toContain('unsubscribe')
        ->and($html)->toContain('tracking_456');
});

test('all email templates use proper markdown components', function () {
    $client = Client::factory()->create();
    $event = Event::factory()->create();

    $mailables = [
        new ReminderEmail($client, $event, '5-day'),
        new AttendanceThankYouEmail($client, $event),
        new AttendanceMissedEmail($client, $event),
        new FollowUpEmail($client, $event, null, 'test'),
    ];

    foreach ($mailables as $mailable) {
        $html = $mailable->render();

        // Check for common Laravel mail components
        expect($html)->toContain('<!DOCTYPE html')
            ->and($html)->toContain('</html>')
            ->and($html)->not->toContain('x-mail::message') // Component should be compiled
            ->and($html)->not->toContain('@if') // Blade directives should be compiled
            ->and($html)->not->toContain('{{'); // Variables should be replaced
    }
});