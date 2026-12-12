<?php

use App\Models\BlogPost;
use App\Models\User;
use App\Support\CloudflareAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const CLOUDFLARE_BEACON = 'static.cloudflareinsights.com/beacon.min.js';

function inProduction(): void
{
    app()->detectEnvironment(fn () => 'production');
}

beforeEach(function () {
    config(['services.cloudflare_analytics.token' => 'test-beacon-token']);
});

test('the beacon loads on public pages in production when a token is set', function (string $path) {
    inProduction();

    $this->get($path)
        ->assertSuccessful()
        ->assertSee(CLOUDFLARE_BEACON, false)
        ->assertSee('data-cf-beacon=\'{"token":"test-beacon-token"}\'', false);
})->with(['/', '/blog', '/now', '/projects', '/tools', '/run-tools', '/contact', '/privacy-policy']);

test('the beacon loads on a blog post in production', function () {
    inProduction();

    $post = BlogPost::factory()->create(['status' => 'published', 'published_at' => now()->subDay()]);

    $this->get(route('blog.post', $post))->assertSuccessful()->assertSee(CLOUDFLARE_BEACON, false);
});

test('the beacon is left out when no token is set', function () {
    inProduction();
    config(['services.cloudflare_analytics.token' => '']);

    $this->get('/')->assertSuccessful()->assertDontSee(CLOUDFLARE_BEACON, false);
    expect(CloudflareAnalytics::enabled())->toBeFalse();
});

test('the beacon is left out outside production', function () {
    expect(app()->environment())->not->toBe('production');

    $this->get('/')->assertSuccessful()->assertDontSee(CLOUDFLARE_BEACON, false);
});

test('the beacon never loads on admin pages', function () {
    inProduction();
    $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));

    foreach (['/admin/blog', '/admin/projects', '/admin/tools', '/admin/now', '/admin/images'] as $path) {
        $this->get($path)->assertSuccessful()->assertDontSee(CLOUDFLARE_BEACON, false);
    }
});

test('the beacon never loads on account settings pages', function () {
    inProduction();
    $this->actingAs(User::factory()->create());

    foreach (['/settings/profile', '/settings/password', '/settings/appearance', '/settings/newsletter'] as $path) {
        $this->get($path)->assertSuccessful()->assertDontSee(CLOUDFLARE_BEACON, false);
    }
});

test('the beacon never loads on sign-in pages', function () {
    inProduction();

    foreach (['/login', '/register', '/forgot-password'] as $path) {
        $this->get($path)->assertSuccessful()->assertDontSee(CLOUDFLARE_BEACON, false);
    }
});

test('the privacy policy names cloudflare web analytics when it is on', function () {
    inProduction();

    $this->get('/privacy-policy')
        ->assertSuccessful()
        ->assertSeeText('Cloudflare Web Analytics')
        ->assertSeeText('sets no cookies')
        ->assertDontSeeText('I do not currently use third-party analytics');
});

test('the privacy policy says there is no third-party analytics when it is off', function () {
    config(['services.cloudflare_analytics.token' => null]);

    $this->get('/privacy-policy')
        ->assertSuccessful()
        ->assertSeeText('I do not currently use third-party analytics')
        ->assertDontSeeText('Cloudflare Web Analytics');
});
