<?php

use App\Mcp\Servers\BlogServer;
use App\Mcp\Tools\Blog\AddLibraryImage;
use App\Mcp\Tools\Blog\AttachHeaderImage;
use App\Mcp\Tools\Blog\CreateBlogDraft;
use App\Mcp\Tools\Blog\CreateSeries;
use App\Mcp\Tools\Blog\GetBlogPost;
use App\Mcp\Tools\Blog\GetSeries;
use App\Mcp\Tools\Blog\ListBlogPosts;
use App\Mcp\Tools\Blog\ListLibraryImages;
use App\Mcp\Tools\Blog\ListSeries;
use App\Mcp\Tools\Blog\PublishBlogPost;
use App\Mcp\Tools\Blog\ReorderSeries;
use App\Mcp\Tools\Blog\SetPostSeries;
use App\Mcp\Tools\Blog\UnscheduleBlogPost;
use App\Mcp\Tools\Blog\UpdateBlogDraft;
use App\Mcp\Tools\Blog\UpdateSeries;
use App\Models\BlogPost;
use App\Models\Series;
use App\Models\Tag;
use App\Models\UploadedImage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Testing\TestResponse;

uses(RefreshDatabase::class);

function mcpAdmin(): User
{
    return User::query()->firstWhere('email', 'aclearmonth@gmail.com')
        ?? User::factory()->create(['email' => 'aclearmonth@gmail.com']);
}

function mcpLibraryImage(string $name = 'Mountains'): UploadedImage
{
    return UploadedImage::create([
        'name' => $name,
        'imageable_id' => 0,
        'imageable_type' => 'library',
        'base64_data' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
    ]);
}

/** @return array<string, mixed> */
function mcpJson(TestResponse $response): array
{
    $content = (fn () => $this->content())->call($response);

    return json_decode($content[0], true, flags: JSON_THROW_ON_ERROR);
}

dataset('blog tools', [
    'list' => [ListBlogPosts::class, []],
    'read' => [GetBlogPost::class, ['id' => 1]],
    'create' => [CreateBlogDraft::class, ['title' => 'Sneaky', 'content' => '<p>Hi</p>']],
    'update' => [UpdateBlogDraft::class, ['id' => 1, 'title' => 'Sneaky']],
    'images' => [ListLibraryImages::class, []],
    'attach' => [AttachHeaderImage::class, ['post_id' => 1, 'image_id' => 1]],
    'add image' => [AddLibraryImage::class, ['name' => 'Sneaky', 'path' => '/images/blog/email-app/desktop-inbox.jpg']],
    'publish' => [PublishBlogPost::class, ['id' => 1, 'confirm' => true]],
    'unschedule' => [UnscheduleBlogPost::class, ['id' => 1]],
    'list series' => [ListSeries::class, []],
    'read series' => [GetSeries::class, ['id' => 1]],
    'create series' => [CreateSeries::class, ['title' => 'Sneaky series']],
    'update series' => [UpdateSeries::class, ['id' => 1, 'title' => 'Sneaky']],
    'set post series' => [SetPostSeries::class, ['post_id' => 1, 'series_id' => null]],
    'reorder series' => [ReorderSeries::class, ['series_id' => 1, 'post_ids' => [1]]],
]);

describe('access', function () {
    test('the admin sees exactly the blog tools, none that delete or unpublish', function () {
        $tools = BlogServer::actingAs(mcpAdmin())->tools();
        $names = (fn () => array_column($this->items, 'name'))->call($tools);

        expect($names)->toEqualCanonicalizing([
            'list-blog-posts', 'get-blog-post', 'create-blog-draft', 'update-blog-draft',
            'list-library-images', 'add-library-image', 'attach-header-image', 'publish-blog-post', 'unschedule-blog-post',
            'list-series', 'get-series', 'create-series', 'update-series', 'set-post-series', 'reorder-series',
        ]);
    });

    test('a non-admin sees no tools', function () {
        $tools = BlogServer::actingAs(User::factory()->create())->tools();

        expect((fn () => $this->items)->call($tools))->toBeEmpty();
    });

    test('a non-admin is refused every tool', function (string $tool, array $arguments) {
        BlogServer::actingAs(User::factory()->create())->tool($tool, $arguments)->assertNotRegistered();
    })->with('blog tools');

    test('a guest is refused every tool', function (string $tool, array $arguments) {
        BlogServer::tool($tool, $arguments)->assertNotRegistered();
    })->with('blog tools');

    test('the http endpoint needs a token', function () {
        $this->postJson('/mcp/blog', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertUnauthorized();
    });

    test('the http endpoint refuses a non-admin token', function () {
        $token = User::factory()->create()->createToken('x', [BlogServer::TOKEN_ABILITY])->plainTextToken;

        $this->withToken($token)
            ->postJson('/mcp/blog', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertForbidden();
    });

    test('the http endpoint refuses an admin token without the blog ability', function () {
        $token = mcpAdmin()->createToken('x', ['something-else'])->plainTextToken;

        $this->withToken($token)
            ->postJson('/mcp/blog', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertForbidden();
    });

    test('the http endpoint serves the admin with a blog token', function () {
        $token = mcpAdmin()->createToken('x', [BlogServer::TOKEN_ABILITY])->plainTextToken;
        BlogPost::factory()->draft()->create(['title' => 'Over the wire']);

        $this->withToken($token)
            ->postJson('/mcp/blog', [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'tools/call',
                'params' => ['name' => 'list-blog-posts', 'arguments' => []],
            ])
            ->assertOk()
            ->assertSee('Over the wire');
    });

    test('the token command issues a token with the blog ability', function () {
        $admin = mcpAdmin();

        $this->artisan('blog:mcp-token')->assertSuccessful();

        expect($admin->tokens()->first()->abilities)->toBe([BlogServer::TOKEN_ABILITY]);

        $this->artisan('blog:mcp-token --revoke')->assertSuccessful();

        expect($admin->tokens()->count())->toBe(0);
    });
});

describe('list-blog-posts', function () {
    test('lists posts with their summary fields', function () {
        $draft = BlogPost::factory()->draft()->create(['title' => 'A draft']);
        BlogPost::factory()->published()->create(['title' => 'A live post']);

        $posts = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(ListBlogPosts::class)->assertOk())['posts'];

        expect($posts)->toHaveCount(2)
            ->and(collect($posts)->firstWhere('id', $draft->id))
            ->toMatchArray(['title' => 'A draft', 'slug' => $draft->slug, 'status' => 'draft', 'published_at' => null]);
    });

    test('filters by status', function () {
        BlogPost::factory()->draft()->create(['title' => 'A draft']);
        BlogPost::factory()->published()->create(['title' => 'A live post']);

        BlogServer::actingAs(mcpAdmin())->tool(ListBlogPosts::class, ['status' => 'draft'])
            ->assertSee('A draft')
            ->assertDontSee('A live post');
    });

    test('rejects an unknown status', function () {
        BlogServer::actingAs(mcpAdmin())->tool(ListBlogPosts::class, ['status' => 'deleted'])->assertHasErrors();
    });
});

describe('get-blog-post', function () {
    test('reads a post in full by id or slug', function () {
        $image = mcpLibraryImage();
        $post = BlogPost::factory()->draft()->create([
            'content' => '<h2>Hello</h2><p>Body</p>',
            'excerpt' => 'An excerpt here',
            'tags' => ['Laravel'],
            'image_id' => $image->id,
        ]);

        $byId = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(GetBlogPost::class, ['id' => $post->id])->assertOk());

        expect($byId)->toMatchArray([
            'id' => $post->id,
            'content' => '<h2>Hello</h2><p>Body</p>',
            'excerpt' => 'An excerpt here',
            'tags' => ['Laravel'],
            'header_image_id' => $image->id,
            'header_image_name' => 'Mountains',
        ]);

        BlogServer::actingAs(mcpAdmin())->tool(GetBlogPost::class, ['slug' => $post->slug])->assertSee('<h2>Hello</h2>');
    });

    test('says when the post does not exist', function () {
        BlogServer::actingAs(mcpAdmin())->tool(GetBlogPost::class, ['id' => 999])->assertHasErrors(['No blog post found']);
    });
});

describe('create-blog-draft', function () {
    test('creates a draft with a unique slug and new tags', function () {
        BlogPost::factory()->published()->create(['slug' => 'my-long-post']);

        BlogServer::actingAs(mcpAdmin())->tool(CreateBlogDraft::class, [
            'title' => 'My Long Post',
            'content' => '<p>Words</p>',
            'excerpt' => 'A summary of the post',
            'tags' => ['Claude', ' Laravel '],
        ])->assertOk();

        $post = BlogPost::where('title', 'My Long Post')->sole();

        expect($post->status)->toBe('draft')
            ->and($post->published_at)->toBeNull()
            ->and($post->slug)->toBe('my-long-post-2')
            ->and($post->tags)->toBe(['Claude', 'Laravel'])
            ->and(Tag::where('name', 'Claude')->exists())->toBeTrue();
    });

    test('ignores an attempt to create it published', function () {
        BlogServer::actingAs(mcpAdmin())->tool(CreateBlogDraft::class, [
            'title' => 'Sneaky post',
            'content' => '<p>Words</p>',
            'status' => 'published',
            'published_at' => now()->toIso8601String(),
        ])->assertOk();

        expect(BlogPost::sole())->status->toBe('draft')->published_at->toBeNull();
    });

    test('needs a title and content', function () {
        BlogServer::actingAs(mcpAdmin())->tool(CreateBlogDraft::class, ['title' => 'No body'])->assertHasErrors();

        expect(BlogPost::count())->toBe(0);
    });
});

describe('update-blog-draft', function () {
    test('changes only the given fields of a draft', function () {
        $post = BlogPost::factory()->draft()->create(['title' => 'Old title', 'excerpt' => 'Old excerpt here', 'tags' => ['PHP']]);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, [
            'id' => $post->id,
            'title' => 'New title',
            'content' => '<p>New body</p>',
        ])->assertOk();

        $post->refresh();

        expect($post->title)->toBe('New title')
            ->and($post->slug)->toBe('new-title')
            ->and($post->content)->toBe('<p>New body</p>')
            ->and($post->excerpt)->toBe('Old excerpt here')
            ->and($post->tags)->toBe(['PHP'])
            ->and($post->status)->toBe('draft')
            ->and($post->content_updated_at)->not->toBeNull();
    });

    test('replaces tags and excerpt', function () {
        $post = BlogPost::factory()->draft()->create(['tags' => ['PHP']]);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, [
            'id' => $post->id,
            'excerpt' => 'A fresh excerpt',
            'tags' => ['Livewire'],
        ])->assertOk();

        expect($post->refresh())->excerpt->toBe('A fresh excerpt')->tags->toBe(['Livewire']);
    });

    test('cannot publish', function () {
        $post = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'status' => 'published'])
            ->assertHasErrors(['publish-blog-post']);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'published_at' => now()->toIso8601String()])
            ->assertHasErrors(['publish-blog-post']);

        expect($post->refresh())->status->toBe('draft')->published_at->toBeNull();
    });

    test('refuses a published post', function () {
        $post = BlogPost::factory()->published()->create(['title' => 'Live']);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'title' => 'Changed'])
            ->assertHasErrors(['Only drafts']);

        expect($post->refresh()->title)->toBe('Live');
    });
});

describe('list-library-images', function () {
    test('lists library images without their data, searchable by name', function () {
        mcpLibraryImage('Mountains');
        mcpLibraryImage('Seaside');
        UploadedImage::create(['imageable_id' => 0, 'imageable_type' => 'pending', 'base64_data' => 'x', 'name' => 'Pending one']);

        $images = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(ListLibraryImages::class)->assertOk())['images'];

        expect(collect($images)->pluck('name')->sort()->values()->all())->toBe(['Mountains', 'Seaside'])
            ->and($images[0])->not->toHaveKey('base64_data');

        BlogServer::actingAs(mcpAdmin())->tool(ListLibraryImages::class, ['search' => 'sea'])
            ->assertSee('Seaside')
            ->assertDontSee('Mountains');
    });
});

describe('attach-header-image', function () {
    test('sets a draft\'s header image from the library', function () {
        $post = BlogPost::factory()->draft()->create();
        $image = mcpLibraryImage();

        BlogServer::actingAs(mcpAdmin())->tool(AttachHeaderImage::class, ['post_id' => $post->id, 'image_id' => $image->id])->assertOk();

        expect($post->refresh()->image_id)->toBe($image->id);
    });

    test('refuses an image outside the library', function () {
        $post = BlogPost::factory()->draft()->create();
        $pending = UploadedImage::create(['imageable_id' => 0, 'imageable_type' => 'pending', 'base64_data' => 'x']);

        BlogServer::actingAs(mcpAdmin())->tool(AttachHeaderImage::class, ['post_id' => $post->id, 'image_id' => $pending->id])
            ->assertHasErrors(['image library']);

        expect($post->refresh()->image_id)->toBeNull();
    });

    test('refuses a published post', function () {
        $post = BlogPost::factory()->published()->create();

        BlogServer::actingAs(mcpAdmin())->tool(AttachHeaderImage::class, ['post_id' => $post->id, 'image_id' => mcpLibraryImage()->id])
            ->assertHasErrors(['Only drafts']);
    });
});

describe('publish-blog-post', function () {
    test('publishes a draft when confirmed', function () {
        $this->freezeTime();
        $post = BlogPost::factory()->draft()->create(['title' => 'Ready', 'excerpt' => 'A good long excerpt']);
        $content = $post->content;

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'confirm' => true])->assertOk();

        $post->refresh();

        expect($post->status)->toBe('published')
            ->and($post->published_at->toDateTimeString())->toBe(now()->toDateTimeString())
            ->and($post->title)->toBe('Ready')
            ->and($post->content)->toBe($content);
    });

    test('will not publish without confirm: true', function (array $arguments) {
        $post = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, ...$arguments])
            ->assertHasErrors(['confirm: true']);

        expect($post->refresh()->status)->toBe('draft');
    })->with([
        'missing' => [[]],
        'false' => [['confirm' => false]],
    ]);

    test('will not publish a draft without an excerpt', function () {
        $post = BlogPost::factory()->draft()->create(['excerpt' => '']);

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'confirm' => true])
            ->assertHasErrors(['an excerpt']);

        expect($post->refresh()->status)->toBe('draft');
    });

    test('refuses a post that is already published', function () {
        $publishedAt = now()->subWeek()->startOfSecond();
        $post = BlogPost::factory()->published()->create(['published_at' => $publishedAt]);

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'confirm' => true])
            ->assertHasErrors(['already published']);

        expect($post->refresh()->published_at->equalTo($publishedAt))->toBeTrue();
    });
});

describe('scheduling', function () {
    beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-16 12:00:00', 'UTC')));

    function mcpReadyDraft(array $attributes = []): BlogPost
    {
        return BlogPost::factory()->draft()->create(['title' => 'Andersverse', 'excerpt' => 'A good long excerpt', 'published_at' => null, ...$attributes]);
    }

    test('schedules a draft for a UK time, and it stays hidden until then', function () {
        $post = mcpReadyDraft();

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, [
            'id' => $post->id, 'publish_at' => '2026-12-16 15:00', 'confirm' => true,
        ])->assertOk());

        expect($result)->toMatchArray(['status' => 'published', 'live' => false, 'scheduled' => true, 'goes_live_at_uk' => 'Wed 16 Dec 2026, 15:00 GMT'])
            ->and($post->refresh()->published_at->toIso8601String())->toBe('2026-12-16T15:00:00+00:00');

        auth()->forgetGuards();
        $this->get(route('blog.post', $post))->assertNotFound();

        $this->travelTo(CarbonImmutable::parse('2026-12-16 15:00:01', 'UTC'));
        $this->get(route('blog.post', $post))->assertOk();
    });

    test('reads UK summer time, and respects an explicit offset', function () {
        $summer = mcpReadyDraft();
        $offset = mcpReadyDraft();

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $summer->id, 'publish_at' => '2027-06-01 15:00', 'confirm' => true])->assertOk();
        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $offset->id, 'publish_at' => '2026-12-20T09:30:00-05:00', 'confirm' => true])->assertOk();

        expect($summer->refresh()->published_at->toIso8601String())->toBe('2027-06-01T14:00:00+00:00')
            ->and($offset->refresh()->published_at->toIso8601String())->toBe('2026-12-20T14:30:00+00:00');
    });

    test('refuses a time in the past, too far ahead, or unreadable', function (string $publishAt, string $error) {
        $post = mcpReadyDraft();

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'publish_at' => $publishAt, 'confirm' => true])
            ->assertHasErrors([$error]);

        expect($post->refresh()->status)->toBe('draft');
    })->with([
        'past' => ['2026-12-16 11:00', 'in the past'],
        'too soon' => ['2026-12-16 12:00:30', 'in the past'],
        'over a year' => ['2028-01-01 10:00', 'more than a year away'],
        'nonsense' => ['next blue moon', 'isn\'t a date and time'],
    ]);

    test('scheduling still needs confirm', function () {
        $post = mcpReadyDraft();

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'publish_at' => '2026-12-16 15:00'])
            ->assertHasErrors(['confirm: true']);

        expect($post->refresh()->status)->toBe('draft');
    });

    test('reschedules a scheduled post, or publishes it now', function () {
        $post = mcpReadyDraft();
        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'publish_at' => '2026-12-16 15:00', 'confirm' => true])->assertOk();

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'publish_at' => '2026-12-17 14:00', 'confirm' => true])->assertOk();
        expect($post->refresh()->published_at->toIso8601String())->toBe('2026-12-17T14:00:00+00:00');

        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'confirm' => true])->assertOk();
        expect($post->refresh()->isLive())->toBeTrue();
    });

    test('unschedule-blog-post takes a scheduled post back to a draft', function () {
        $post = mcpReadyDraft();
        BlogServer::actingAs(mcpAdmin())->tool(PublishBlogPost::class, ['id' => $post->id, 'publish_at' => '2026-12-16 15:00', 'confirm' => true])->assertOk();

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(UnscheduleBlogPost::class, ['id' => $post->id])->assertOk());

        expect($result)->toMatchArray(['status' => 'draft', 'published_at' => null, 'scheduled' => false])
            ->and($post->refresh()->status)->toBe('draft');

        $this->travelTo(CarbonImmutable::parse('2026-12-16 16:00:00', 'UTC'));
        auth()->forgetGuards();
        $this->get(route('blog.post', $post))->assertNotFound();
    });

    test('unschedule-blog-post refuses a live post', function () {
        $post = BlogPost::factory()->published()->create(['published_at' => now()->subDay()]);

        BlogServer::actingAs(mcpAdmin())->tool(UnscheduleBlogPost::class, ['id' => $post->id])->assertHasErrors(['already live']);

        expect($post->refresh()->isLive())->toBeTrue();
    });

    test('a scheduled post can still be edited and given a header before it goes live', function () {
        $post = BlogPost::factory()->published()->create(['published_at' => now()->addHours(3)]);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'title' => 'Fixed typo'])->assertOk();
        BlogServer::actingAs(mcpAdmin())->tool(AttachHeaderImage::class, ['post_id' => $post->id, 'image_id' => mcpLibraryImage()->id])->assertOk();

        expect($post->refresh())->title->toBe('Fixed typo')->status->toBe('published')
            ->and($post->published_at->toIso8601String())->toBe(now()->addHours(3)->toIso8601String())
            ->and($post->image_id)->not->toBeNull();
    });
});

describe('series', function () {
    test('create-series makes a series with a slug from the title', function () {
        $series = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(CreateSeries::class, [
            'title' => 'AI Email Handling',
            'description' => 'How my email went from a forwarded note to an app.',
        ])->assertOk());

        expect($series)->toMatchArray([
            'title' => 'AI Email Handling',
            'slug' => 'ai-email-handling',
            'description' => 'How my email went from a forwarded note to an app.',
            'post_count' => 0,
            'public_url' => null,
            'posts' => [],
        ])->and($series['admin_url'])->toEndWith('/admin/series/'.$series['id'].'/edit');
    });

    test('create-series takes a slug and refuses one already used', function () {
        Series::factory()->create(['slug' => 'taken']);

        BlogServer::actingAs(mcpAdmin())->tool(CreateSeries::class, ['title' => 'Mine', 'slug' => 'Taken'])
            ->assertHasErrors(['already uses the slug "taken"']);

        BlogServer::actingAs(mcpAdmin())->tool(CreateSeries::class, ['title' => 'Mine', 'slug' => 'My Own Slug'])->assertOk();

        expect(Series::where('slug', 'my-own-slug')->exists())->toBeTrue();
    });

    test('list-series and get-series show parts in reading order with what is live', function () {
        $series = Series::factory()->create(['title' => 'Email', 'slug' => 'email']);
        $two = BlogPost::factory()->draft()->create(['title' => 'Part two', 'series_id' => $series->id, 'series_order' => 2]);
        $one = BlogPost::factory()->published()->create(['title' => 'Part one', 'series_id' => $series->id, 'series_order' => 1]);
        Series::factory()->create(['title' => 'Another']);

        $listed = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(ListSeries::class)->assertOk())['series'];

        expect(array_column($listed, 'title'))->toBe(['Another', 'Email']);

        foreach ([['id' => $series->id], ['slug' => 'email']] as $arguments) {
            $read = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(GetSeries::class, $arguments)->assertOk());

            expect($read)->toMatchArray(['post_count' => 2, 'published_post_count' => 1, 'public_url' => route('blog.series', $series)])
                ->and(array_column($read['posts'], 'id'))->toBe([$one->id, $two->id])
                ->and(array_column($read['posts'], 'live'))->toBe([true, false]);
        }

        BlogServer::actingAs(mcpAdmin())->tool(GetSeries::class, ['slug' => 'nope'])->assertHasErrors(['No series found']);
    });

    test('update-series changes only what is given', function () {
        $series = Series::factory()->create(['title' => 'Old', 'slug' => 'old', 'description' => 'Kept']);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateSeries::class, ['id' => $series->id, 'title' => 'New title'])->assertOk();

        expect($series->refresh())->title->toBe('New title')->slug->toBe('old')->description->toBe('Kept');

        BlogServer::actingAs(mcpAdmin())->tool(UpdateSeries::class, ['id' => $series->id, 'slug' => 'New Slug', 'description' => ''])->assertOk();

        expect($series->refresh())->slug->toBe('new-slug')->description->toBeNull();
    });

    test('update-series needs confirm to change the slug of a live series', function () {
        $series = Series::factory()->create(['slug' => 'live']);
        BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => 1]);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateSeries::class, ['id' => $series->id, 'slug' => 'moved'])
            ->assertHasErrors(['confirm: true']);

        expect($series->refresh()->slug)->toBe('live');

        BlogServer::actingAs(mcpAdmin())->tool(UpdateSeries::class, ['id' => $series->id, 'slug' => 'moved', 'confirm' => true])->assertOk();

        expect($series->refresh()->slug)->toBe('moved');
    });

    test('set-post-series adds a draft as the next part, or at a given part', function () {
        $series = Series::factory()->create();
        BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);
        $next = BlogPost::factory()->draft()->create();
        $later = BlogPost::factory()->draft()->create();

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $next->id, 'series_id' => $series->id])->assertOk());

        expect($result['post'])->toMatchArray(['series_id' => $series->id, 'series_order' => 2])
            ->and($result['series']['post_count'])->toBe(2);

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $later->id, 'series_id' => $series->id, 'series_order' => 5])->assertOk();

        expect($later->refresh()->series_order)->toBe(5);
    });

    test('set-post-series refuses a part number another post has', function () {
        $series = Series::factory()->create();
        BlogPost::factory()->draft()->create(['title' => 'First', 'series_id' => $series->id, 'series_order' => 1]);
        $post = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => $series->id, 'series_order' => 1])
            ->assertHasErrors(['Part 1 of this series is already "First"']);

        expect($post->refresh()->series_id)->toBeNull();
    });

    test('set-post-series takes a post out of its series', function () {
        $series = Series::factory()->create();
        $post = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => null])->assertOk());

        expect($post->refresh())->series_id->toBeNull()->series_order->toBeNull()
            ->and($result['series'])->toBeNull()
            ->and($result['left_series_id'])->toBe($series->id);
    });

    test('set-post-series needs confirm for a published post', function () {
        $series = Series::factory()->create();
        $post = BlogPost::factory()->published()->create();

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => $series->id])
            ->assertHasErrors(['confirm: true']);

        expect($post->refresh()->series_id)->toBeNull();

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => $series->id, 'confirm' => true])->assertOk();

        expect($post->refresh())->series_id->toBe($series->id)->series_order->toBe(1);
    });

    test('set-post-series keeps a published post as it is without confirm when nothing changes', function () {
        $series = Series::factory()->create();
        $post = BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => 1]);

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => $series->id])->assertOk();
    });

    test('set-post-series rejects an unknown series or post, and needs series_id', function () {
        $post = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => 999])
            ->assertHasErrors(['No series found with that id']);
        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => 999, 'series_id' => null])
            ->assertHasErrors(['No blog post found']);
        BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id])->assertHasErrors();
    });

    test('reorder-series renumbers every part', function () {
        $series = Series::factory()->create();
        $a = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);
        $b = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 2]);
        $c = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 7]);

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(ReorderSeries::class, [
            'series_id' => $series->id,
            'post_ids' => [$c->id, $a->id, $b->id],
        ])->assertOk());

        expect(array_column($result['posts'], 'id'))->toBe([$c->id, $a->id, $b->id])
            ->and(array_column($result['posts'], 'series_order'))->toBe([1, 2, 3]);
    });

    test('reorder-series needs every part and only those', function () {
        $series = Series::factory()->create();
        $a = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);
        $b = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 2]);
        $stranger = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(ReorderSeries::class, ['series_id' => $series->id, 'post_ids' => [$b->id]])
            ->assertHasErrors(["Missing: {$a->id}."]);
        BlogServer::actingAs(mcpAdmin())->tool(ReorderSeries::class, ['series_id' => $series->id, 'post_ids' => [$b->id, $a->id, $stranger->id]])
            ->assertHasErrors(["Not in this series: {$stranger->id}"]);

        expect($a->refresh()->series_order)->toBe(1);
    });

    test('reorder-series needs confirm to renumber a published part', function () {
        $series = Series::factory()->create();
        $live = BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => 1]);
        $draft = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 2]);

        BlogServer::actingAs(mcpAdmin())->tool(ReorderSeries::class, ['series_id' => $series->id, 'post_ids' => [$draft->id, $live->id]])
            ->assertHasErrors(['confirm: true']);

        expect($live->refresh()->series_order)->toBe(1);

        BlogServer::actingAs(mcpAdmin())->tool(ReorderSeries::class, ['series_id' => $series->id, 'post_ids' => [$draft->id, $live->id], 'confirm' => true])->assertOk();

        expect($live->refresh()->series_order)->toBe(2);
    });

    test('create-blog-draft can make the next part of a series', function () {
        $series = Series::factory()->create(['title' => 'Email']);
        BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => 1]);

        $post = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(CreateBlogDraft::class, [
            'title' => 'Part two',
            'content' => '<p>More</p>',
            'series_id' => $series->id,
        ])->assertOk());

        expect($post)->toMatchArray(['series_id' => $series->id, 'series_order' => 2, 'series_title' => 'Email', 'status' => 'draft']);
    });

    test('create-blog-draft creates nothing when the part number is taken', function () {
        $series = Series::factory()->create();
        BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);

        BlogServer::actingAs(mcpAdmin())->tool(CreateBlogDraft::class, [
            'title' => 'Clash',
            'content' => '<p>More</p>',
            'series_id' => $series->id,
            'series_order' => 1,
        ])->assertHasErrors(['already']);

        expect(BlogPost::where('title', 'Clash')->exists())->toBeFalse();
    });

    test('update-blog-draft moves a draft into, within and out of a series', function () {
        $series = Series::factory()->create();
        $post = BlogPost::factory()->draft()->create();

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'series_id' => $series->id])->assertOk();
        expect($post->refresh())->series_id->toBe($series->id)->series_order->toBe(1);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'series_order' => 3])->assertOk();
        expect($post->refresh()->series_order)->toBe(3);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'title' => 'Still in it'])->assertOk();
        expect($post->refresh()->series_order)->toBe(3);

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'series_id' => null])->assertOk();
        expect($post->refresh())->series_id->toBeNull()->series_order->toBeNull();

        BlogServer::actingAs(mcpAdmin())->tool(UpdateBlogDraft::class, ['id' => $post->id, 'series_order' => 2])
            ->assertHasErrors(['isn\'t in a series']);
    });

    test('list-blog-posts filters to a series in reading order', function () {
        $series = Series::factory()->create();
        $two = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 2]);
        $one = BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);
        BlogPost::factory()->draft()->create();

        $posts = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(ListBlogPosts::class, ['series_id' => $series->id])->assertOk())['posts'];

        expect(array_column($posts, 'id'))->toBe([$one->id, $two->id])
            ->and(array_column($posts, 'series_order'))->toBe([1, 2]);
    });

    test('a series made over MCP shows on the live parts', function () {
        $series = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(CreateSeries::class, ['title' => 'AI Email Handling'])->assertOk());
        $one = BlogPost::factory()->published()->create(['title' => 'Forwarded note']);
        $two = BlogPost::factory()->published()->create(['title' => 'My own app']);

        foreach ([$one, $two] as $post) {
            BlogServer::actingAs(mcpAdmin())->tool(SetPostSeries::class, ['post_id' => $post->id, 'series_id' => $series['id'], 'confirm' => true])->assertOk();
        }

        $this->get(route('blog.post', $two))->assertOk()->assertSee('AI Email Handling')->assertSee('Forwarded note');
        $this->get('/blog/series/ai-email-handling')->assertOk()->assertSee('My own app');
    });
});

describe('add-library-image', function () {
    /** A real PNG of the given size, as base64. */
    function mcpPngBase64(int $width = 800, int $height = 450): string
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);

        return base64_encode((string) ob_get_clean());
    }

    test('adds an image from a file on the site', function () {
        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, [
            'name' => 'Email on a laptop',
            'path' => '/images/blog/email-app/desktop-inbox.jpg',
        ])->assertOk());

        $image = UploadedImage::library()->sole();

        expect($result['image'])->toMatchArray(['id' => $image->id, 'name' => 'Email on a laptop', 'mime' => 'image/jpeg'])
            ->and($image->base64_data)->toStartWith('data:image/jpeg;base64,')
            ->and($image->binary())->toBe(file_get_contents(public_path('images/blog/email-app/desktop-inbox.jpg')));
    });

    test('accepts the path as a full site URL too', function () {
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, [
            'name' => 'From a URL',
            'path' => 'https://dregozone.com/images/blog/email-app/desktop-inbox.jpg',
        ])->assertOk();

        expect(UploadedImage::library()->count())->toBe(1);
    });

    test('adds an image from base64 or a data URI', function () {
        $png = mcpPngBase64();

        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'Plain', 'image_base64' => $png])->assertOk();
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'Data URI', 'image_base64' => 'data:image/jpeg;base64,'.$png])->assertOk();

        // The type comes from the bytes, never from what the caller claims.
        expect(UploadedImage::library()->pluck('base64_data')->map(fn ($data) => strstr($data, ',', true))->all())
            ->toBe(['data:image/png;base64', 'data:image/png;base64']);
    });

    test('attaches the new image to a draft as its header in the same call', function () {
        $draft = BlogPost::factory()->draft()->create();

        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, [
            'name' => 'Part 2 header',
            'image_base64' => mcpPngBase64(1600, 900),
            'attach_to_post_id' => $draft->id,
        ])->assertOk());

        expect($draft->refresh()->image_id)->toBe($result['image']['id'])
            ->and($result['post']['header_image_name'])->toBe('Part 2 header')
            ->and($result['image']['suitable_for_social_card'])->toBeTrue()
            ->and($result)->not->toHaveKey('note');
    });

    test('says when an image is too small or tall for a link card', function () {
        $result = mcpJson(BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, [
            'name' => 'A phone screenshot',
            'path' => '/images/blog/email-app/phone-inbox.jpg',
        ])->assertOk());

        expect($result['image']['suitable_for_social_card'])->toBeFalse()
            ->and($result['note'])->toContain('link preview card');
    });

    test('refuses to attach to a published or missing post, and adds nothing', function () {
        $live = BlogPost::factory()->published()->create();

        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'x', 'image_base64' => mcpPngBase64(), 'attach_to_post_id' => $live->id])
            ->assertHasErrors(['This post is live']);
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'x', 'image_base64' => mcpPngBase64(), 'attach_to_post_id' => 999])
            ->assertHasErrors(['No blog post found']);

        expect(UploadedImage::count())->toBe(0)
            ->and($live->refresh()->image_id)->toBeNull();
    });

    test('refuses paths outside the blog image folder', function (string $path) {
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'x', 'path' => $path])
            ->assertHasErrors(['must be an image file on the site under /images/blog/']);

        expect(UploadedImage::count())->toBe(0);
    })->with([
        'climbing out' => '/images/blog/../../.env',
        'climbing out to public' => '/images/blog/../../favicon.ico',
        'another public folder' => '/images/home/hero-aurora.webp',
        'a folder, not a file' => '/images/blog/email-app',
        'a missing file' => '/images/blog/nope.jpg',
        'the root itself' => '/',
    ]);

    test('refuses SVG, non-images, bad base64 and oversized files', function (array $arguments, string $error) {
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'x', ...$arguments])->assertHasErrors([$error]);

        expect(UploadedImage::count())->toBe(0);
    })->with([
        'an svg on the site' => [['path' => '/images/blog/email-app/evolution.svg'], 'SVG isn\'t accepted'],
        'an svg as base64' => [['image_base64' => base64_encode('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')], 'SVG isn\'t accepted'],
        'text' => [['image_base64' => base64_encode('hello, not an image')], 'isn\'t a JPEG, PNG, WebP or GIF'],
        'not base64' => [['image_base64' => '***not base64***'], 'isn\'t valid base64'],
        'over 2 MB' => [['image_base64' => base64_encode(str_repeat('a', AddLibraryImage::MAX_BYTES + 1))], 'over 2 MB'],
    ]);

    test('needs exactly one of path and image_base64', function () {
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, ['name' => 'x'])->assertHasErrors(['Give path']);
        BlogServer::actingAs(mcpAdmin())->tool(AddLibraryImage::class, [
            'name' => 'x',
            'path' => '/images/blog/email-app/desktop-inbox.jpg',
            'image_base64' => mcpPngBase64(),
        ])->assertHasErrors(['not both']);

        expect(UploadedImage::count())->toBe(0);
    });
});
