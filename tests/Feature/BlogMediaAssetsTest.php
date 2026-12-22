<?php

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Post images and videos ship in public/ with each deploy, because Forge's ephemeral
 * servers lose anything uploaded at runtime.
 */
test('the andersverse post images ship with the site', function (string $file) {
    expect(public_path("images/blog/andersverse/{$file}"))->toBeFile();
})->with([
    'o01-corner-city.jpg',
    'h04-lounge-reveal.jpg',
    'n-today.jpg',
    'n-capture.jpg',
    'n-messages.jpg',
    'o03-pods-glide.jpg',
    'o-desk-session.jpg',
    'n-usage.jpg',
    'n-projects.jpg',
    'n-mail-activity.jpg',
    'o-think-idea.jpg',
    'o-interview-feedback.jpg',
    'a-laptop-talk.jpg',
    'h05-autumn-hello.jpg',
    'architecture.svg',
    'video-poster.jpg',
]);

test('the AI email handling series images ship with the site', function (string $file) {
    expect(public_path("images/blog/{$file}"))->toBeFile();
})->with([
    // Part 1: AI now (safely) handles some of my emails
    'mail-assistant/splash.jpg',
    'mail-assistant/route-1-intake.svg',
    'mail-assistant/route-2-sorting.svg',
    'mail-assistant/route-3-delivery.svg',
    'mail-assistant/n-mail-held.jpg',
    'mail-assistant/n-mail-activity.jpg',
    // Part 2: From a forwarded note to my own AI email app
    'email-app/evolution.svg',
    'email-app/part-2-header.jpg',
    'email-app/desktop-inbox.jpg',
    'email-app/phone-inbox.jpg',
    'email-app/private.jpg',
    'email-app/suspicious.jpg',
    'email-app/why.jpg',
    'email-app/ai-draft.jpg',
    'email-app/models.jpg',
    'email-app/signatures.jpg',
    'email-app/actions.jpg',
]);

test('the CalmTube post images ship with the site', function (string $file) {
    expect(public_path("images/blog/calm-tube/{$file}"))->toBeFile();
})->with([
    'header.jpg',
    'feed.jpg',
    'same-video.jpg',
    'weekly-cap.jpg',
]);

test('blog videos stay small enough to keep in git', function () {
    $videos = glob(public_path('videos/blog/*.mp4'));

    expect($videos)->not->toBeEmpty();

    foreach ($videos as $video) {
        expect(filesize($video))->toBeLessThan(25 * 1024 * 1024, basename($video).' is over 25 MB: re-encode it smaller.');
    }
});

test('the post preview renders media embedded in the content', function () {
    $admin = User::factory()->create(['email' => 'aclearmonth@gmail.com']);
    $post = BlogPost::factory()->draft()->create([
        'content' => '<figure><img src="/images/blog/andersverse/n-today.jpg" alt="Today"></figure>'
            .'<video controls><source src="/videos/blog/andersverse-promo.mp4" type="video/mp4"></video>',
    ]);

    $this->actingAs($admin)
        ->get("/admin/blog/{$post->id}/preview")
        ->assertOk()
        ->assertSee('src="/images/blog/andersverse/n-today.jpg"', false)
        ->assertSee('src="/videos/blog/andersverse-promo.mp4"', false);
});
