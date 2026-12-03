<?php

use App\Jobs\SendNewsletter;
use App\Livewire\Admin\NewsletterSendPanel;
use App\Livewire\Admin\NewsletterSubscriberList;
use App\Mail\NewsletterIssue;
use App\Models\BlogPost;
use App\Models\NewsletterSend;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
});

function newsletterSendAdmin(): User
{
    $user = User::factory()->create(['email' => 'owner@example.com', 'name' => 'Owner']);

    $admin = new class extends User
    {
        protected $table = 'users';

        public function isAdmin(): bool
        {
            return true;
        }
    };
    $admin->setRawAttributes($user->getAttributes(), true);
    $admin->exists = true;

    return $admin;
}

function seedSubscribers(): void
{
    NewsletterSubscriber::create(['email' => 'one@example.com', 'is_subscribed' => true, 'subscribed_at' => now(), 'confirmed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'two@example.com', 'is_subscribed' => true, 'subscribed_at' => now(), 'confirmed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'pending@example.com', 'is_subscribed' => true, 'subscribed_at' => now()]);
    NewsletterSubscriber::create(['email' => 'gone@example.com', 'is_subscribed' => false, 'subscribed_at' => now(), 'confirmed_at' => now(), 'unsubscribed_at' => now()]);
}

test('the test send goes only to the admin', function () {
    seedSubscribers();
    $post = BlogPost::factory()->draft()->create(['title' => 'Draft to check']);

    $this->actingAs(newsletterSendAdmin());

    Livewire::test(NewsletterSendPanel::class, ['post' => $post])
        ->call('sendTest')
        ->assertSee('Test sent to your own address.');

    Mail::assertSent(NewsletterIssue::class, 1);
    Mail::assertSent(NewsletterIssue::class, fn (NewsletterIssue $mail) => $mail->hasTo('owner@example.com') && $mail->isTest);
    Mail::assertNothingQueued();
    expect(NewsletterSend::count())->toBe(0);
});

test('the real send queues one mail per confirmed subscriber and records the send', function () {
    seedSubscribers();
    $post = BlogPost::factory()->published()->create(['title' => 'Fresh post']);

    $this->actingAs(newsletterSendAdmin());

    Livewire::test(NewsletterSendPanel::class, ['post' => $post])
        ->assertSee('Send to 2 subscribers')
        ->call('sendToSubscribers')
        ->assertSee('Sending to subscribers');

    Mail::assertQueued(NewsletterIssue::class, 2);
    foreach (['one@example.com', 'two@example.com'] as $email) {
        Mail::assertQueued(NewsletterIssue::class, fn (NewsletterIssue $mail) => $mail->hasTo($email));
    }
    foreach (['pending@example.com', 'gone@example.com'] as $email) {
        Mail::assertNotQueued(NewsletterIssue::class, fn (NewsletterIssue $mail) => $mail->hasTo($email));
    }

    $send = NewsletterSend::sole();
    expect($send->status)->toBe('sent')
        ->and($send->recipients_count)->toBe(2)
        ->and($send->sent_at)->not->toBeNull()
        ->and(NewsletterSubscriber::where('email', 'one@example.com')->value('emails_sent'))->toBe(1)
        ->and(NewsletterSubscriber::where('email', 'pending@example.com')->value('emails_sent'))->toBe(0);
});

test('sending is done by a queued job', function () {
    Queue::fake();
    seedSubscribers();
    $post = BlogPost::factory()->published()->create();

    $this->actingAs(newsletterSendAdmin());
    Livewire::test(NewsletterSendPanel::class, ['post' => $post])->call('sendToSubscribers');

    Queue::assertPushed(SendNewsletter::class, fn (SendNewsletter $job) => $job->send->blog_post_id === $post->id);
    expect(NewsletterSend::sole()->status)->toBe('queued');
});

test('sends are spread out to the configured rate', function () {
    config(['newsletter.send_per_minute' => 1]);
    seedSubscribers();
    $post = BlogPost::factory()->published()->create();
    $send = NewsletterSend::create(['blog_post_id' => $post->id, 'subject' => $post->title]);

    (new SendNewsletter($send))->handle();

    $delays = [];
    Mail::assertQueued(NewsletterIssue::class, function (NewsletterIssue $mail) use (&$delays) {
        $delays[] = $mail->delay;

        return true;
    });
    expect($delays)->toHaveCount(2)
        ->and($delays[1]->greaterThan($delays[0]))->toBeTrue();
});

test('the email has a working unsubscribe link and the one-click headers', function () {
    $subscriber = NewsletterSubscriber::create(['email' => 'one@example.com', 'is_subscribed' => true, 'subscribed_at' => now(), 'confirmed_at' => now()]);
    $post = BlogPost::factory()->published()->create(['title' => 'Header post', 'excerpt' => 'The short version.']);

    $mail = new NewsletterIssue($post, $subscriber);

    $mail->assertHasSubject('Header post')
        ->assertSeeInHtml('The short version.')
        ->assertSeeInHtml('Read the full post')
        ->assertSeeInHtml(route('blog.post', $post))
        ->assertSeeInHtml($subscriber->unsubscribeUrl());

    $headers = $mail->headers()->text;
    expect($headers['List-Unsubscribe'])->toBe('<'.$subscriber->unsubscribeUrl().'>')
        ->and($headers['List-Unsubscribe-Post'])->toBe('List-Unsubscribe=One-Click');

    $this->get($subscriber->unsubscribeUrl())->assertOk()->assertSee('successfully unsubscribed');
    expect($subscriber->fresh()->is_subscribed)->toBeFalse();
});

test('one-click unsubscribe works by POST without a CSRF token', function () {
    $subscriber = NewsletterSubscriber::create(['email' => 'one@example.com', 'is_subscribed' => true, 'subscribed_at' => now(), 'confirmed_at' => now()]);

    $this->post($subscriber->unsubscribeUrl(), ['List-Unsubscribe' => 'One-Click'])->assertOk();
    expect($subscriber->fresh()->is_subscribed)->toBeFalse();

    $this->post(route('emails.unsubscribe', ['email' => 'one@example.com', 'key' => 'wrong']))->assertNotFound();
});

test('the same post cannot be sent twice', function () {
    seedSubscribers();
    $post = BlogPost::factory()->published()->create();

    $this->actingAs(newsletterSendAdmin());

    Livewire::test(NewsletterSendPanel::class, ['post' => $post])->call('sendToSubscribers');
    Livewire::test(NewsletterSendPanel::class, ['post' => $post])
        ->assertSee('Sent to 2 subscribers')
        ->call('sendToSubscribers')
        ->assertSee('haven&#039;t been sent', false);

    expect(NewsletterSend::count())->toBe(1);
    Mail::assertQueued(NewsletterIssue::class, 2);
});

test('drafts and future posts cannot be sent', function (string $state) {
    seedSubscribers();
    $post = $state === 'draft'
        ? BlogPost::factory()->draft()->create()
        : BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);

    $this->actingAs(newsletterSendAdmin());

    Livewire::test(NewsletterSendPanel::class, ['post' => $post])
        ->assertSee('Publish this post to send it')
        ->call('sendToSubscribers');

    expect(NewsletterSend::count())->toBe(0);
    Mail::assertNothingQueued();
})->with(['draft', 'future']);

test('only the admin can send', function () {
    seedSubscribers();
    $post = BlogPost::factory()->published()->create();

    $this->actingAs(User::factory()->create());

    Livewire::test(NewsletterSendPanel::class, ['post' => $post])->call('sendToSubscribers')->assertForbidden();
    Livewire::test(NewsletterSendPanel::class, ['post' => $post])->call('sendTest')->assertForbidden();

    expect(NewsletterSend::count())->toBe(0);
    Mail::assertNothingOutgoing();
});

test('the preview page shows the send panel and the subscribers page shows the history', function () {
    seedSubscribers();
    $post = BlogPost::factory()->published()->create(['title' => 'History post']);
    NewsletterSend::create(['blog_post_id' => $post->id, 'subject' => 'History post', 'status' => 'sent', 'recipients_count' => 2, 'sent_at' => now()]);

    $this->actingAs(newsletterSendAdmin());

    $this->get(route('admin.blog.preview', $post->id))->assertOk()->assertSee('Send test to me');

    Livewire::test(NewsletterSubscriberList::class)
        ->assertSee('Send history')
        ->assertSee('History post')
        ->assertSee('Sent');
});
