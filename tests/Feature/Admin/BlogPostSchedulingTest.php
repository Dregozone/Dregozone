<?php

use App\Livewire\Admin\BlogPostForm;
use App\Livewire\Admin\BlogPostList;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-06-10 12:00:00');
    $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));
});

test('the list shows a scheduled post with its UK go-live time', function () {
    BlogPost::factory()->scheduled()->create(['published_at' => '2026-06-12 08:00:00']);

    Livewire::test(BlogPostList::class)
        ->assertSeeInOrder(['</thead>', 'Scheduled', 'Fri 12 Jun 2026, 09:00 BST', 'Preview', 'Unschedule'], false);
});

test('a scheduled post becomes published and public by itself when its time comes', function () {
    $post = BlogPost::factory()->scheduled()->create(['published_at' => '2026-06-12 08:00:00']);

    Carbon::setTestNow('2026-06-12 07:59:59');
    expect($post->fresh()->displayStatus())->toBe('scheduled');
    auth()->logout();
    $this->get(route('blog.post', $post))->assertNotFound();

    Carbon::setTestNow('2026-06-12 08:00:00');
    expect($post->fresh()->displayStatus())->toBe('published');
    $this->get(route('blog.post', $post))->assertSuccessful();

    $this->actingAs(User::firstWhere('email', 'aclearmonth@gmail.com'));
    Livewire::test(BlogPostList::class)
        ->assertSee('Unpublish')
        ->assertDontSee('Goes live')
        ->set('status', 'published')
        ->assertSee($post->title)
        ->set('status', 'scheduled')
        ->assertDontSee($post->title);
});

test('the status filter separates draft, scheduled and published posts', function (string $status, string $title) {
    BlogPost::factory()->draft()->create(['title' => 'Alpha words']);
    BlogPost::factory()->scheduled()->create(['title' => 'Bravo words']);
    BlogPost::factory()->published()->create(['title' => 'Charlie words']);

    $list = Livewire::test(BlogPostList::class)->set('status', $status)->assertSee($title);

    foreach (array_diff(['Alpha words', 'Bravo words', 'Charlie words'], [$title]) as $other) {
        $list->assertDontSee($other);
    }
})->with([
    ['draft', 'Alpha words'],
    ['scheduled', 'Bravo words'],
    ['published', 'Charlie words'],
]);

test('the form schedules a post, taking the time as UK time', function () {
    $post = BlogPost::factory()->draft()->create();

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->set('status', 'scheduled')
        ->set('published_at', '2026-06-12T09:00')
        ->call('save')
        ->assertHasNoErrors();

    $post->refresh();
    expect($post->isScheduled())->toBeTrue()
        ->and($post->published_at->toDateTimeString())->toBe('2026-06-12 08:00:00');

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->assertSet('status', 'scheduled')
        ->assertSet('published_at', '2026-06-12T09:00');
});

test('scheduling needs a time in the future', function (?string $time) {
    $post = BlogPost::factory()->draft()->create();

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->set('status', 'scheduled')
        ->set('published_at', $time)
        ->call('save')
        ->assertHasErrors('published_at');

    expect($post->fresh()->status)->toBe('draft');
})->with([null, '2026-06-10T12:30']);

test('switching a scheduled post to published publishes it now', function () {
    $post = BlogPost::factory()->scheduled()->create();

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->set('status', 'published')
        ->call('save')
        ->assertHasNoErrors();

    expect($post->fresh()->isLive())->toBeTrue();
});

test('unscheduling from the list takes the post back to a draft', function () {
    $post = BlogPost::factory()->scheduled()->create();

    Livewire::test(BlogPostList::class)->call('toggleStatus', $post->id);

    expect($post->fresh()->status)->toBe('draft')
        ->and($post->fresh()->published_at)->toBeNull();
});
