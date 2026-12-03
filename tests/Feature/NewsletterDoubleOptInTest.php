<?php

use App\Livewire\NewsletterSignup;
use App\Livewire\Settings\Newsletter;
use App\Mail\NewsletterConfirmation;
use App\Mail\NewsletterWelcome;
use App\Models\BlogPost;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
});

function signUp(string $email = 'reader@example.com', string $name = ''): void
{
    Livewire::test(NewsletterSignup::class)
        ->set('email', $email)
        ->set('name', $name)
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('subscribed', true)
        ->assertSee('check your inbox');
}

function confirmedSubscriber(array $attributes = []): NewsletterSubscriber
{
    return NewsletterSubscriber::create(array_merge([
        'email' => 'confirmed@example.com',
        'is_subscribed' => true,
        'subscribed_at' => now()->subMonth(),
        'confirmed_at' => now()->subMonth(),
    ], $attributes));
}

test('signing up creates an unconfirmed subscriber and queues a confirmation email', function () {
    signUp();

    $subscriber = NewsletterSubscriber::sole();

    expect($subscriber->is_subscribed)->toBeTrue()
        ->and($subscriber->confirmed_at)->toBeNull()
        ->and($subscriber->consent_ip_hash)->toHaveLength(64)
        ->and($subscriber->consent_ip_hash)->not->toContain('127.0.0.1');

    Mail::assertQueued(NewsletterConfirmation::class, fn ($mail) => $mail->hasTo('reader@example.com'));
    Mail::assertNotQueued(NewsletterWelcome::class);
});

test('the confirmation email links to a signed confirmation url', function () {
    signUp();

    $mail = new NewsletterConfirmation(NewsletterSubscriber::sole());

    $mail->assertHasSubject('Please confirm your subscription')
        ->assertSeeInHtml('/newsletter/confirm/')
        ->assertSeeInHtml('signature=')
        ->assertSeeInHtml(config('newsletter.frequency'));
});

test('the signed link confirms once and sends the welcome email once', function () {
    signUp();
    $subscriber = NewsletterSubscriber::sole();
    $url = $subscriber->confirmationUrl();

    $this->get($url)->assertOk()->assertSee("You're subscribed");
    expect($subscriber->fresh()->confirmed_at)->not->toBeNull();

    $this->get($url)->assertOk();

    Mail::assertQueued(NewsletterWelcome::class, 1);
});

test('a tampered or expired link does not confirm', function () {
    signUp();
    $subscriber = NewsletterSubscriber::sole();

    $this->get($subscriber->confirmationUrl().'x')->assertForbidden()->assertSee('This link has expired');

    $other = NewsletterSubscriber::create(['email' => 'other@example.com', 'is_subscribed' => true, 'subscribed_at' => now()]);
    $tampered = str_replace('/confirm/'.$subscriber->id, '/confirm/'.$other->id, $subscriber->confirmationUrl());
    $this->get($tampered)->assertForbidden();

    $url = $subscriber->confirmationUrl();
    $this->travel(8)->days();
    $this->get($url)->assertForbidden();

    expect($subscriber->fresh()->confirmed_at)->toBeNull()
        ->and($other->fresh()->confirmed_at)->toBeNull();
    Mail::assertNotQueued(NewsletterWelcome::class);
});

test('a link for someone who has since unsubscribed does not resubscribe them', function () {
    signUp();
    $subscriber = NewsletterSubscriber::sole();
    $url = $subscriber->confirmationUrl();
    $subscriber->unsubscribe();

    $this->get($url)->assertStatus(410)->assertSee('You unsubscribed');

    expect($subscriber->fresh()->confirmed_at)->toBeNull();
});

test('re-submitting an unconfirmed address re-sends the email, throttled, without failing', function () {
    signUp('again@example.com');
    signUp('again@example.com');

    Mail::assertQueued(NewsletterConfirmation::class, 1);
    expect(NewsletterSubscriber::count())->toBe(1);

    $this->travel(11)->minutes();
    signUp('Again@Example.com');

    Mail::assertQueued(NewsletterConfirmation::class, 2);
    expect(NewsletterSubscriber::count())->toBe(1);
});

test('an address already confirmed gets no email and the same reply', function () {
    confirmedSubscriber();

    signUp('confirmed@example.com');

    Mail::assertNothingQueued();
    expect(NewsletterSubscriber::sole()->confirmed_at)->not->toBeNull();
});

test('coming back after unsubscribing needs a fresh confirmation', function () {
    confirmedSubscriber(['is_subscribed' => false, 'unsubscribed_at' => now()->subWeek()]);

    signUp('confirmed@example.com');

    $subscriber = NewsletterSubscriber::sole();
    expect($subscriber->is_subscribed)->toBeTrue()
        ->and($subscriber->unsubscribed_at)->toBeNull()
        ->and($subscriber->confirmed_at)->toBeNull();
    Mail::assertQueued(NewsletterConfirmation::class, 1);
});

test('the welcome email links the three most-viewed published posts and the unsubscribe link', function () {
    BlogPost::factory()->published()->create(['title' => 'Most read', 'views' => 900]);
    BlogPost::factory()->published()->create(['title' => 'Second', 'views' => 500]);
    BlogPost::factory()->published()->create(['title' => 'Third', 'views' => 300]);
    BlogPost::factory()->published()->create(['title' => 'Fourth', 'views' => 10]);
    BlogPost::factory()->draft()->create(['title' => 'Draft with views', 'views' => 9999]);

    $subscriber = confirmedSubscriber();
    $mail = new NewsletterWelcome($subscriber);

    $mail->assertSeeInOrderInHtml(['Most read', 'Second', 'Third'])
        ->assertDontSeeInHtml('Fourth')
        ->assertDontSeeInHtml('Draft with views')
        ->assertSeeInHtml($subscriber->unsubscribeUrl());
});

test('the migration treats existing subscribers as confirmed', function () {
    $migration = require database_path('migrations/2026_12_02_000010_add_confirmation_to_newsletter_subscribers_table.php');
    $migration->down();

    DB::table('newsletter_subscribers')->insert([
        'email' => 'old@example.com',
        'is_subscribed' => true,
        'subscribed_at' => '2026-05-01 10:00:00',
        'secret_key' => str_repeat('a', 64),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration->up();

    expect(NewsletterSubscriber::sole()->confirmed_at->toDateTimeString())->toBe('2026-05-01 10:00:00');
});

test('export, admin counts and stats include only confirmed subscribers', function () {
    confirmedSubscriber(['email' => 'yes@example.com']);
    NewsletterSubscriber::create(['email' => 'pending@example.com', 'is_subscribed' => true, 'subscribed_at' => now()]);

    expect(NewsletterSubscriber::active()->pluck('email')->all())->toBe(['yes@example.com'])
        ->and(NewsletterSubscriber::pending()->pluck('email')->all())->toBe(['pending@example.com']);

    config(['services.stats.token' => 'secret-token']);
    $this->getJson('/api/stats/daily', ['Authorization' => 'Bearer secret-token'])
        ->assertOk()
        ->assertJsonPath('newsletter_subscribers', 1);
});

test('a signed-in user with a verified email is confirmed straight away from settings', function () {
    $user = User::factory()->create(['email' => 'verified@example.com']);

    $this->actingAs($user);
    Livewire::test(Newsletter::class)
        ->set('subscriptionStatus', 'subscribed')
        ->assertSet('pendingConfirmation', false);

    expect(NewsletterSubscriber::sole()->confirmed_at)->not->toBeNull();
    Mail::assertNotQueued(NewsletterConfirmation::class);
    Mail::assertQueued(NewsletterWelcome::class, 1);
});

test('a signed-in user without a verified email is sent a confirmation link from settings', function () {
    $user = User::factory()->unverified()->create(['email' => 'unverified@example.com']);

    $this->actingAs($user);
    Livewire::test(Newsletter::class)
        ->set('subscriptionStatus', 'subscribed')
        ->assertSet('pendingConfirmation', true)
        ->assertSee('check your inbox');

    expect(NewsletterSubscriber::sole()->confirmed_at)->toBeNull();
    Mail::assertQueued(NewsletterConfirmation::class, 1);
});

test('every sign-up form says how often emails are sent', function () {
    $this->get('/')->assertSee(config('newsletter.frequency'));
    $this->get('/blog')->assertSee(config('newsletter.frequency'));
    $this->get('/privacy-policy')->assertSee('double opt-in');
});
