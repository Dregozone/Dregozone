<?php

use App\Livewire\Admin\BlogPostForm;
use App\Livewire\BlogPost as BlogPostComponent;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function longContent(): string
{
    return '<h2>First</h2><p>'.str_repeat('word ', 500).'</p>'
        .'<h2>Second</h2><pre><code>php artisan test</code></pre><p>'.str_repeat('word ', 500).'</p>'
        .'<h3>Third</h3><p>'.str_repeat('word ', 500).'</p>';
}

test('the post shows its reading time, contents and an in-post subscribe box when long', function () {
    $post = BlogPost::factory()->published()->create(['content' => longContent()]);

    $this->get(route('blog.post', $post))
        ->assertSuccessful()
        ->assertSee('7 min read')
        ->assertSee('<h2 id="first">First</h2>', false)
        ->assertSee('href="#second"', false)
        ->assertSee('href="#third"', false)
        ->assertSee('data-post-cta', false)
        ->assertSee('<pre><code>php artisan test</code></pre>', false);
});

test('a short post has no contents and no in-post subscribe box', function () {
    $post = BlogPost::factory()->published()->create(['content' => '<h2>Only</h2><p>Short post.</p>']);

    $this->get(route('blog.post', $post))
        ->assertSuccessful()
        ->assertSee('1 min read')
        ->assertDontSee('data-toc', false)
        ->assertDontSee('data-post-cta', false)
        ->assertSee('<h2>Only</h2>', false);
});

test('blog cards show the reading time', function () {
    BlogPost::factory()->published()->create(['content' => '<p>'.str_repeat('word ', 700).'</p>']);

    $this->get(route('blog'))->assertSee('4 min');
});

test('updated date shows only when the words changed more than a day after publishing', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subDays(10)]);

    expect($post->updatedDate())->toBeNull();

    $post->content_updated_at = now()->subDays(10)->addHours(20);
    expect($post->updatedDate())->toBeNull();

    $post->content_updated_at = now()->subDays(2);
    expect($post->updatedDate()?->toDateString())->toBe(now()->subDays(2)->toDateString());

    $post->save();

    $this->get(route('blog.post', $post))->assertSeeText('Updated '.now()->subDays(2)->format('j M Y'));
});

test('counting a view does not mark the post as updated', function () {
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subDays(10)]);

    $this->get(route('blog.post', $post))->assertDontSee('Updated ');

    expect($post->fresh()->updatedDate())->toBeNull();
});

test('editing the words in the admin records when they changed', function () {
    $this->actingAs(User::factory()->create());
    $post = BlogPost::factory()->published()->create(['published_at' => now()->subDays(10)]);

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->set('content', str_repeat('new words ', 30))
        ->call('save');

    expect($post->fresh()->content_updated_at)->not->toBeNull()
        ->and($post->fresh()->updatedDate())->not->toBeNull();
});

test('related posts prefer more shared tags, then the most recent', function () {
    $post = BlogPost::factory()->published()->create(['tags' => ['Laravel', 'PHP', 'Testing']]);

    BlogPost::factory()->published()->create(['tags' => ['Laravel'], 'published_at' => now()->subDay()]);
    $threeTags = BlogPost::factory()->published()->create(['tags' => ['testing', 'PHP', 'Laravel'], 'published_at' => now()->subDays(20)]);
    $twoTagsOld = BlogPost::factory()->published()->create(['tags' => ['PHP', 'Testing'], 'published_at' => now()->subDays(15)]);
    $twoTagsNew = BlogPost::factory()->published()->create(['tags' => ['PHP', 'Laravel'], 'published_at' => now()->subDays(5)]);
    BlogPost::factory()->published()->create(['tags' => ['CSS'], 'published_at' => now()->subHour()]);
    BlogPost::factory()->draft()->create(['tags' => ['Laravel', 'PHP', 'Testing']]);

    $related = Livewire::test(BlogPostComponent::class, ['post' => $post])->instance()->relatedPosts();

    expect($related->pluck('id')->all())->toBe([$threeTags->id, $twoTagsNew->id, $twoTagsOld->id]);
});

test('related posts fill up with the most recent posts when few share tags', function () {
    $post = BlogPost::factory()->published()->create(['tags' => ['Laravel']]);
    $match = BlogPost::factory()->published()->create(['tags' => ['Laravel'], 'published_at' => now()->subDays(30)]);
    $recent = BlogPost::factory()->published()->create(['tags' => ['CSS'], 'published_at' => now()->subDay()]);
    $older = BlogPost::factory()->published()->create(['tags' => null, 'published_at' => now()->subDays(3)]);
    BlogPost::factory()->published()->create(['tags' => ['CSS'], 'published_at' => now()->subDays(9)]);

    $related = Livewire::test(BlogPostComponent::class, ['post' => $post])->instance()->relatedPosts();

    expect($related->pluck('id')->all())->toBe([$match->id, $recent->id, $older->id]);
});
