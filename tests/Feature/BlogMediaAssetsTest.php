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
