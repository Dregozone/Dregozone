<?php

use App\Livewire\Contact;
use App\Mail\ContactAcknowledgement;
use App\Mail\NewContactMessage;
use App\Mail\UnansweredWorkRequests;
use App\Models\ContactMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutDefer();

    Mail::fake();

    config()->set('services.admin_notify.email', 'admin@example.com');
});

function sendContactMessage(string $email = 'sender@example.com', string $type = 'general'): Testable
{
    return Livewire::test(Contact::class)
        ->set('name', 'Sender Name')
        ->set('email', $email)
        ->set('subject', 'A question for you')
        ->set('message', 'This is a message that is long enough.')
        ->set('type', $type)
        ->call('submit')
        ->assertHasNoErrors();
}

function makeWorkRequest(array $attributes = []): ContactMessage
{
    return ContactMessage::query()->forceCreate(array_merge([
        'name' => 'Client',
        'email' => 'client@example.com',
        'subject' => 'Build me a site',
        'message' => 'Please build me a website.',
        'type' => 'work_request',
        'status' => 'new',
        'created_at' => now()->subHours(49),
        'updated_at' => now()->subHours(49),
    ], $attributes));
}

test('submitting the form queues one acknowledgement to the sender and still notifies the admin', function () {
    sendContactMessage();

    Mail::assertQueued(ContactAcknowledgement::class, 1);
    Mail::assertQueued(ContactAcknowledgement::class, fn (ContactAcknowledgement $mail): bool => $mail->hasTo('sender@example.com'));
    Mail::assertSent(NewContactMessage::class, 1);
});

test('the acknowledgement repeats the subject and says when to expect a reply', function () {
    config()->set('contact.reply_time', 'within a week or so');
    sendContactMessage();

    $mail = new ContactAcknowledgement(ContactMessage::sole());

    $mail->assertHasSubject("Thanks, I've got your message")
        ->assertSeeInHtml('A question for you')
        ->assertSeeInHtml('within a week or so')
        ->assertDontSeeInHtml('questions about scope')
        ->assertDontSeeInHtml('newsletter')
        ->assertHasReplyTo('admin@example.com');
});

test('work requests get a line about next steps', function () {
    sendContactMessage(type: 'work_request');

    (new ContactAcknowledgement(ContactMessage::sole()))->assertSeeInHtml('questions about scope');
});

test('a second submission from the same address within an hour sends no second acknowledgement', function () {
    sendContactMessage('repeat@example.com');
    sendContactMessage('Repeat@Example.com');
    sendContactMessage('someone-else@example.com');

    Mail::assertQueued(ContactAcknowledgement::class, 2);
    Mail::assertQueued(ContactAcknowledgement::class, fn ($mail): bool => $mail->hasTo('someone-else@example.com'));
    expect(ContactMessage::count())->toBe(3);

    $this->travel(61)->minutes();
    sendContactMessage('repeat@example.com');

    Mail::assertQueued(ContactAcknowledgement::class, 3);
});

test('the reminder reports work requests older than 48 hours that have not been actioned', function () {
    makeWorkRequest(['subject' => 'Waiting new']);
    makeWorkRequest(['subject' => 'Waiting read', 'status' => 'read']);
    makeWorkRequest(['subject' => 'Too recent', 'created_at' => now()->subHours(47)]);
    makeWorkRequest(['subject' => 'Replied', 'status' => 'replied']);
    makeWorkRequest(['subject' => 'Actioned', 'status' => 'actioned']);
    makeWorkRequest(['subject' => 'Ignored', 'status' => 'ignored']);
    makeWorkRequest(['subject' => 'General', 'type' => 'general']);

    $this->artisan('contact:remind-unanswered')->assertSuccessful();

    Mail::assertSent(UnansweredWorkRequests::class, function (UnansweredWorkRequests $mail): bool {
        return $mail->hasTo('admin@example.com')
            && $mail->contactMessages->pluck('subject')->sort()->values()->all() === ['Waiting new', 'Waiting read'];
    });

    $mail = new UnansweredWorkRequests(ContactMessage::query()->unansweredWorkRequests()->get(), 48);
    $mail->assertHasSubject('Dregozone — 2 unanswered work requests')
        ->assertSeeInHtml('Waiting new')
        ->assertDontSeeInHtml('Replied');
});

test('the reminder sends nothing when every work request has been dealt with', function () {
    makeWorkRequest(['status' => 'replied']);

    $this->artisan('contact:remind-unanswered')
        ->expectsOutput('No unanswered work requests.')
        ->assertSuccessful();

    Mail::assertNothingSent();
});

test('the reminder is scheduled daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'contact:remind-unanswered'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('45 8 * * *');
});

test('the daily stats count unanswered work requests', function () {
    config(['services.stats.token' => 'secret-token']);

    makeWorkRequest();
    makeWorkRequest(['status' => 'read']);
    makeWorkRequest(['status' => 'actioned']);
    makeWorkRequest(['created_at' => now()->subHour()]);

    $this->getJson('/api/stats/daily', ['Authorization' => 'Bearer secret-token'])
        ->assertOk()
        ->assertJsonPath('unanswered_work_requests', 2);
});
