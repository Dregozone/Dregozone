<?php

use App\Livewire\Admin\BlogPostForm;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Every JSON-LD block in a page, decoded. */
function jsonLdBlocks(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

function getFoundAdmin(): User
{
    $user = User::factory()->create();

    $admin = new class extends User
    {
        protected $table = 'users';

        public function isAdmin(): bool
        {
            return true;
        }
    };
    $admin->setRawAttributes($user->getAttributes(), true);
    $admin->exists = true;

    return $admin;
}

test('the sitemap is valid XML listing public pages and published posts only', function () {
    $published = BlogPost::factory()->published()->create(['slug' => 'live-post']);
    BlogPost::factory()->draft()->create(['slug' => 'draft-post']);
    BlogPost::factory()->create(['slug' => 'future-post', 'status' => 'published', 'published_at' => now()->addWeek()]);

    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();

    $entries = [];
    foreach ($xml->url as $url) {
        $entries[(string) $url->loc] = (string) $url->lastmod;
    }
    $locs = array_keys($entries);

    expect($locs)->toContain(
        route('home'), route('now'), route('blog'), route('projects'), route('tools'),
        route('run-tools'), route('run-tools.race-time-predictor'), route('run-tools.split-planner'), route('contact'), route('privacy-policy'), route('blog.post', $published),
    )
        ->not->toContain(route('blog.post', 'draft-post'))
        ->not->toContain(route('blog.post', 'future-post'))
        ->and(implode(' ', $locs))->not->toContain('/admin')
        ->not->toContain('/login')
        ->not->toContain('/settings');

    expect($entries[route('blog.post', $published)])->toBe($published->updated_at->toAtomString());
});

test('robots.txt points to the sitemap', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('User-agent: *', false)
        ->assertSee('Sitemap: '.route('sitemap'), false);
});

test('the feed is RSS 2.0 with the latest published posts only', function () {
    BlogPost::factory()->published()->create([
        'title' => 'Feed & friends',
        'slug' => 'feed-and-friends',
        'excerpt' => 'A summary for feed readers.',
        'tags' => ['Laravel'],
    ]);
    BlogPost::factory()->draft()->create(['title' => 'Secret draft']);
    BlogPost::factory()->create(['title' => 'Not yet', 'status' => 'published', 'published_at' => now()->addDay()]);

    $response = $this->get('/feed')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse()
        ->and((string) $xml['version'])->toBe('2.0')
        ->and(count($xml->channel->item))->toBe(1);

    $item = $xml->channel->item[0];
    expect((string) $item->title)->toBe('Feed & friends')
        ->and((string) $item->link)->toBe(route('blog.post', 'feed-and-friends'))
        ->and((string) $item->description)->toBe('A summary for feed readers.')
        ->and((string) $item->pubDate)->not->toBeEmpty()
        ->and((string) $item->category)->toBe('Laravel');
});

test('the feed holds at most twenty posts, newest first', function () {
    foreach (range(1, 22) as $day) {
        BlogPost::factory()->create(['title' => "Post {$day}", 'status' => 'published', 'published_at' => now()->subDays($day)]);
    }

    $xml = simplexml_load_string($this->get('/feed')->getContent());

    expect(count($xml->channel->item))->toBe(20)
        ->and((string) $xml->channel->item[0]->title)->toBe('Post 1');
});

test('public pages advertise the feed', function (string $path) {
    $this->get($path)
        ->assertOk()
        ->assertSee('<link rel="alternate" type="application/rss+xml"', false)
        ->assertSee(route('feed'), false);
})->with(['/', '/blog', '/now', '/projects', '/tools', '/run-tools', '/run-tools/race-time-predictor', '/run-tools/split-planner', '/contact', '/privacy-policy']);

test('the blog page links to the RSS feed beside the newsletter', function () {
    $this->get('/blog')->assertOk()->assertSee('Subscribe by RSS');
});

test('the home page has Person JSON-LD', function () {
    $blocks = jsonLdBlocks($this->get('/')->assertOk()->getContent());

    expect($blocks)->toHaveCount(1)
        ->and($blocks[0]['@type'])->toBe('Person')
        ->and($blocks[0]['name'])->toBe('Anders Learmonth')
        ->and($blocks[0]['url'])->toBe(route('home'))
        ->and($blocks[0]['sameAs'])->toContain('https://github.com/Dregozone');
});

test('posts have BlogPosting and BreadcrumbList JSON-LD', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'Structured </script> post', 'slug' => 'structured-post']);

    $html = $this->get(route('blog.post', $post))->assertOk()->getContent();

    $blocks = jsonLdBlocks($html);
    expect($blocks)->toHaveCount(1);

    $graph = collect($blocks[0]['@graph'])->keyBy('@type');

    expect($graph['BlogPosting']['headline'])->toBe('Structured </script> post')
        ->and($graph['BlogPosting']['datePublished'])->toBe($post->published_at->toIso8601String())
        ->and($graph['BlogPosting']['dateModified'])->not->toBeEmpty()
        ->and($graph['BlogPosting']['image'])->not->toBeEmpty()
        ->and($graph['BlogPosting']['author']['name'])->toBe('Anders Learmonth')
        ->and($graph['BreadcrumbList']['itemListElement'])->toHaveCount(3)
        ->and($graph['BreadcrumbList']['itemListElement'][2]['item'])->toBe(route('blog.post', $post));
});

test('projects, tools and the pace calculator have their own descriptions', function (string $path, string $expected) {
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->toContain('<meta name="description" content="'.e($expected))
        ->toContain('<meta property="og:description" content="'.e($expected))
        ->not->toContain('<meta name="description" content="Anders Learmonth — senior full-stack engineer');
})->with([
    'projects' => ['/projects', 'Projects by Anders Learmonth'],
    'tools' => ['/tools', 'Small, free tools built by Anders Learmonth'],
    'pace calculator' => ['/run-tools', 'Free running pace calculator'],
    'race time predictor' => ['/run-tools/race-time-predictor', 'Free race time predictor'],
    'split planner' => ['/run-tools/split-planner', 'Free running split planner'],
]);

test('the admin post form shows the canonical URL to copy', function () {
    $post = BlogPost::factory()->published()->create(['slug' => 'cross-post-me']);

    $this->actingAs(getFoundAdmin());

    Livewire::test(BlogPostForm::class, ['postId' => $post->id])
        ->assertSee(route('blog.post', 'cross-post-me'))
        ->assertSee('Use this as the canonical URL when cross-posting');

    Livewire::test(BlogPostForm::class)
        ->assertDontSee('Use this as the canonical URL when cross-posting');
});
