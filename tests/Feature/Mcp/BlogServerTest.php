<?php

use App\Mcp\Servers\BlogServer;
use App\Mcp\Tools\Blog\AttachHeaderImage;
use App\Mcp\Tools\Blog\CreateBlogDraft;
use App\Mcp\Tools\Blog\GetBlogPost;
use App\Mcp\Tools\Blog\ListBlogPosts;
use App\Mcp\Tools\Blog\ListLibraryImages;
use App\Mcp\Tools\Blog\PublishBlogPost;
use App\Mcp\Tools\Blog\UpdateBlogDraft;
use App\Models\BlogPost;
use App\Models\Tag;
use App\Models\UploadedImage;
use App\Models\User;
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
    'publish' => [PublishBlogPost::class, ['id' => 1, 'confirm' => true]],
]);

describe('access', function () {
    test('the admin sees exactly the blog tools, none that delete or unpublish', function () {
        $tools = BlogServer::actingAs(mcpAdmin())->tools();
        $names = (fn () => array_column($this->items, 'name'))->call($tools);

        expect($names)->toEqualCanonicalizing([
            'list-blog-posts', 'get-blog-post', 'create-blog-draft', 'update-blog-draft',
            'list-library-images', 'attach-header-image', 'publish-blog-post',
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
