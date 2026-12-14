<?php

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.debug' => false]);

    Route::get('/_test/abort/{code}', fn (int $code) => abort($code));
    Route::get('/_test/explode', fn () => throw new RuntimeException('Boom'));
});

test('a missing page shows the branded 404 with links and the latest posts', function () {
    BlogPost::factory()->published()->create(['title' => 'Newest Post', 'published_at' => now()->subDay()]);
    BlogPost::factory()->published()->create(['title' => 'Older Post', 'published_at' => now()->subDays(5)]);
    BlogPost::factory()->draft()->create(['title' => 'Secret Draft']);
    BlogPost::factory()->published()->create(['title' => 'Future Post', 'published_at' => now()->addWeek()]);

    $this->get('/this-page-does-not-exist')
        ->assertNotFound()
        ->assertSee('error 404')
        ->assertSee('Page not found')
        ->assertSee('href="/blog"', false)
        ->assertSee('href="/projects"', false)
        ->assertSee('href="/"', false)
        ->assertSeeInOrder(['Latest posts', 'Newest Post', 'Older Post'])
        ->assertDontSee('Secret Draft')
        ->assertDontSee('Future Post')
        ->assertDontSee('wire:', false)
        ->assertDontSee('Laravel');
});

test('the 404 still renders when the database is unavailable', function () {
    // A separate, broken default connection; the shared test connection is left alone.
    $default = config('database.default');
    config([
        'database.connections.broken' => ['driver' => 'sqlite', 'database' => '/nonexistent/path/database.sqlite', 'prefix' => ''],
        'database.default' => 'broken',
    ]);

    $response = $this->get('/this-page-does-not-exist');

    config(['database.default' => $default]); // so RefreshDatabase can roll back

    $response->assertNotFound()
        ->assertSee('Page not found')
        ->assertDontSee('Latest posts');
});

test('an unexpected error shows the branded 500 without touching the database', function () {
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    $this->get('/_test/explode')
        ->assertStatus(500)
        ->assertSee('error 500')
        ->assertSee('Something went wrong')
        ->assertSee('href="/blog"', false)
        ->assertDontSee('Boom')
        ->assertDontSee('wire:', false);

    expect($queries)->toBe(0);
});

test('maintenance mode shows the branded 503', function () {
    $this->get('/_test/abort/503')
        ->assertStatus(503)
        ->assertSee('error 503')
        ->assertSee('Back shortly');
});

test('an expired form shows the branded 419', function () {
    $this->get('/_test/abort/419')
        ->assertStatus(419)
        ->assertSee('error 419')
        ->assertSee('Page expired');
});

test('error pages are not indexed and are standalone', function (int $code) {
    $this->get("/_test/abort/{$code}")
        ->assertStatus($code)
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertDontSee('livewire', false)
        ->assertDontSee('csrf-token', false);
})->with([404, 419, 500, 503]);
