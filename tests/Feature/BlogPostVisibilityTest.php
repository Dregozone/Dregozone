<?php

use App\Mail\NewsletterIssue;
use App\Models\BlogPost;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function visibilityAdmin(): User
{
    return User::query()->firstWhere('email', 'aclearmonth@gmail.com')
        ?? User::factory()->create(['email' => 'aclearmonth@gmail.com']);
}

test('a guest gets a 404, not an error, for a draft', function () {
    $draft = BlogPost::factory()->draft()->create(['published_at' => null]);

    $this->get(route('blog.post', $draft))->assertNotFound();

    expect($draft->refresh()->views)->toBe(0);
});

test('a guest gets a 404 for a scheduled post', function () {
    $scheduled = BlogPost::factory()->published()->create(['published_at' => now()->addDay()]);

    $this->get(route('blog.post', $scheduled))->assertNotFound();
});

test('a signed-in non-admin gets a 404 for a draft', function () {
    $draft = BlogPost::factory()->draft()->create(['published_at' => null]);

    $this->actingAs(User::factory()->create())->get(route('blog.post', $draft))->assertNotFound();
});

test('the admin opening a draft\'s public link goes to its preview', function () {
    $draft = BlogPost::factory()->draft()->create(['published_at' => null]);

    $this->actingAs(visibilityAdmin())->get(route('blog.post', $draft))
        ->assertRedirect(route('admin.blog.preview', $draft->id));
});

test('a live post still shows', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'Out in the open']);

    $this->get(route('blog.post', $post))->assertOk()->assertSee('Out in the open');
});

test('a test email of a draft links to the admin preview', function () {
    $draft = BlogPost::factory()->draft()->create(['published_at' => null]);
    $subscriber = new NewsletterSubscriber(['email' => 'me@example.com', 'name' => 'Me']);
    $subscriber->secret_key = 'test-send';

    (new NewsletterIssue($draft, $subscriber, isTest: true))
        ->assertSeeInHtml(route('admin.blog.preview', $draft->id))
        ->assertDontSeeInHtml(route('blog.post', $draft).'"')
        ->assertSeeInHtml("isn't published yet", false);
});

test('an email of a live post links to the post', function () {
    $post = BlogPost::factory()->published()->create();
    $subscriber = new NewsletterSubscriber(['email' => 'me@example.com', 'name' => 'Me']);
    $subscriber->secret_key = 'abc';

    (new NewsletterIssue($post, $subscriber))
        ->assertSeeInHtml(route('blog.post', $post))
        ->assertDontSeeInHtml("isn't published yet", false);
});
