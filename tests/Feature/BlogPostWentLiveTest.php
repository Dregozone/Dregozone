<?php

use App\Mail\BlogPostWentLive;
use App\Models\BlogPost;
use App\Models\Series;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    Mail::fake();
    config()->set('services.admin_notify.email', 'admin@example.com');
    $this->travelTo(CarbonImmutable::parse('2026-12-17 14:59:00', 'UTC'));
});

function runGoLiveCheck(): void
{
    test()->artisan('blog:notify-went-live')->assertSuccessful();
}

test('a scheduled post is emailed about once, when its time comes, not when it is scheduled', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'Andersverse', 'published_at' => '2026-12-17 15:00:00']);

    runGoLiveCheck();
    Mail::assertNothingSent();

    $this->travelTo(CarbonImmutable::parse('2026-12-17 15:00:00', 'UTC'));
    runGoLiveCheck();
    runGoLiveCheck();

    Mail::assertSent(BlogPostWentLive::class, 1);
    Mail::assertSent(BlogPostWentLive::class, fn (BlogPostWentLive $mail) => $mail->hasTo('admin@example.com') && $mail->post->is($post));
    expect($post->refresh()->live_notified_at)->not->toBeNull();
});

test('the email names the post and links to it, its edit page and its preview', function () {
    $series = Series::factory()->create(['title' => 'AI Email Handling']);
    $post = BlogPost::factory()->published()->create([
        'title' => 'From a forwarded note to my own AI email app',
        'published_at' => '2026-12-17 14:00:00',
        'series_id' => $series->id,
        'series_order' => 2,
    ]);

    $mail = new BlogPostWentLive($post);

    $mail->assertHasSubject('Blog post published: From a forwarded note to my own AI email app');
    $mail->assertSeeInHtml('Thu 17 Dec 2026, 14:00 GMT');
    $mail->assertSeeInHtml(route('blog.post', $post));
    $mail->assertSeeInHtml(route('admin.blog.edit', $post->id));
    $mail->assertSeeInHtml(route('admin.blog.preview', $post->id));
    $mail->assertSeeInHtml('part 2 of the series');
});

test('a post published now is emailed about on the next run', function () {
    $post = BlogPost::factory()->draft()->create();

    $post->update(['status' => 'published', 'published_at' => now()]);
    runGoLiveCheck();

    Mail::assertSent(BlogPostWentLive::class, fn (BlogPostWentLive $mail) => $mail->post->is($post));
});

test('drafts, scheduled posts and posts already emailed about are left alone', function () {
    BlogPost::factory()->draft()->create();
    BlogPost::factory()->published()->create(['published_at' => now()->addHour()]);
    BlogPost::factory()->published()->create(['published_at' => now()->subWeek(), 'live_notified_at' => now()->subWeek()]);

    runGoLiveCheck();

    Mail::assertNothingSent();
});

test('editing a live post does not email again', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subMinute()]);
    runGoLiveCheck();

    $post->update(['title' => 'A fixed typo']);
    runGoLiveCheck();

    Mail::assertSent(BlogPostWentLive::class, 1);
});

test('a post unpublished and published again is emailed about again', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subMinute()]);
    runGoLiveCheck();

    $post->update(['status' => 'draft', 'published_at' => null]);
    expect($post->refresh()->live_notified_at)->toBeNull();

    $post->update(['status' => 'published', 'published_at' => now()]);
    runGoLiveCheck();

    Mail::assertSent(BlogPostWentLive::class, 2);
});

test('a live post moved back to a future date is emailed about again at the new time', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subMinute()]);
    runGoLiveCheck();

    $post->update(['published_at' => now()->addDay()]);
    runGoLiveCheck();
    Mail::assertSent(BlogPostWentLive::class, 1);

    $this->travel(1)->day();
    runGoLiveCheck();
    Mail::assertSent(BlogPostWentLive::class, 2);
});

test('sends nothing, and marks nothing, without an admin address', function () {
    config()->set('services.admin_notify.email', null);
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subMinute()]);

    runGoLiveCheck();

    Mail::assertNothingSent();
    expect($post->refresh()->live_notified_at)->toBeNull();
});

test('a failed send is tried again on the next run', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subMinute()]);
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('Resend is down'));

    runGoLiveCheck();

    expect($post->refresh()->live_notified_at)->toBeNull();
});

test('the check runs hourly, with a lock that expires', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'blog:notify-went-live'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and($event->expiresAt)->toBe(10);
});

test('a post published now is emailed about straight away, without waiting for the hourly check', function () {
    $post = BlogPost::factory()->draft()->create();

    $post->update(['status' => 'published', 'published_at' => now()]);
    app()->terminate();

    Mail::assertSent(BlogPostWentLive::class, 1);
    Mail::assertSent(BlogPostWentLive::class, fn (BlogPostWentLive $mail) => $mail->post->is($post));
    expect($post->refresh()->live_notified_at)->not->toBeNull();

    runGoLiveCheck();
    Mail::assertSent(BlogPostWentLive::class, 1);
});

test('scheduling a post, or editing one already emailed about, sends nothing at once', function () {
    BlogPost::factory()->published()->create(['published_at' => now()->addHour()]);
    $live = BlogPost::factory()->published()->create(['published_at' => now()->subWeek(), 'live_notified_at' => now()->subWeek()]);
    $live->update(['title' => 'A fixed typo']);
    app()->terminate();

    Mail::assertNothingSent();
});
