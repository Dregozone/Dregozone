<?php

use App\Livewire\Blog;
use App\Livewire\BlogPost as BlogPostComponent;
use App\Livewire\Home;
use App\Livewire\Tools;
use App\Models\BlogPost;
use App\Models\Project;
use App\Models\Tool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('home page renders successfully', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('Skip to main content', false)
        ->assertSee('id="main-content"', false)
        ->assertSee('rel="manifest"', false)
        ->assertSee('name="theme-color"', false);
});

test('blog page renders with published posts', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'My Published Post']);

    Livewire::test(Blog::class)->assertSee('My Published Post');
});

test('blog page search filters results by title', function () {
    BlogPost::factory()->published()->create(['title' => 'Laravel Tips and Tricks']);
    BlogPost::factory()->published()->create(['title' => 'Unrelated Article']);

    Livewire::test(Blog::class)
        ->set('search', 'Laravel Tips')
        ->assertSee('Laravel Tips and Tricks')
        ->assertDontSee('Unrelated Article');
});

test('blog page search filters results by excerpt', function () {
    BlogPost::factory()->published()->create([
        'title' => 'First Post',
        'excerpt' => 'This discusses a unique excerpt topic',
    ]);
    BlogPost::factory()->published()->create([
        'title' => 'Second Post',
        'excerpt' => 'Completely different subject matter here',
    ]);

    Livewire::test(Blog::class)
        ->set('search', 'unique excerpt topic')
        ->assertSee('First Post')
        ->assertDontSee('Second Post');
});

test('blog page tag filter works', function () {
    BlogPost::factory()->published()->create(['title' => 'Laravel Post', 'tags' => ['Laravel', 'PHP']]);
    BlogPost::factory()->published()->create(['title' => 'CSS Post', 'tags' => ['CSS']]);

    Livewire::test(Blog::class)
        ->set('tag', 'Laravel')
        ->assertSee('Laravel Post')
        ->assertDontSee('CSS Post');
});

test('blog page sort by latest works', function () {
    BlogPost::factory()->published()->create([
        'title' => 'Older Post',
        'published_at' => now()->subDays(10),
    ]);
    BlogPost::factory()->published()->create([
        'title' => 'Newer Post',
        'published_at' => now()->subDay(),
    ]);

    $component = Livewire::test(Blog::class)->set('sortBy', 'latest');
    $component->assertSee('Newer Post')->assertSee('Older Post');
});

test('blog page sort by oldest works', function () {
    BlogPost::factory()->published()->create([
        'title' => 'Old Article',
        'published_at' => now()->subDays(20),
    ]);
    BlogPost::factory()->published()->create([
        'title' => 'Recent Article',
        'published_at' => now()->subDay(),
    ]);

    Livewire::test(Blog::class)
        ->set('sortBy', 'oldest')
        ->assertSee('Old Article')
        ->assertSee('Recent Article');
});

test('blog page sort by popular works', function () {
    BlogPost::factory()->published()->create(['title' => 'Low Views Post', 'views' => 5]);
    BlogPost::factory()->published()->create(['title' => 'High Views Post', 'views' => 500]);

    Livewire::test(Blog::class)
        ->set('sortBy', 'popular')
        ->assertSee('High Views Post')
        ->assertSee('Low Views Post');
});

test('blog page shows empty state when no posts', function () {
    Livewire::test(Blog::class)
        ->assertDontSee('<article');
});

test('blog post detail page renders for published post', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'A Detailed Post']);

    Livewire::test(BlogPostComponent::class, ['post' => $post])
        ->assertSee('A Detailed Post');
});

test('blog post detail page returns 404 for nonexistent slug', function () {
    $this->get('/blog/this-slug-does-not-exist')->assertNotFound();
});

test('blog post detail page increments view count', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    Livewire::test(BlogPostComponent::class, ['post' => $post]);

    expect($post->fresh()->views)->toBe(1);
});

test('projects page renders', function () {
    $this->get('/projects')->assertSuccessful();
});

test('now page renders with professional profile content', function () {
    BlogPost::factory()->published()->create([
        'title' => 'Shipping Better Laravel Apps',
        'views' => 725,
    ]);
    Project::factory()->create([
        'title' => 'Current Client Portal',
        'description' => 'Improving a Livewire-powered workflow for day-to-day operational use.',
        'status' => 'in_progress',
    ]);
    Project::factory()->create([
        'title' => 'Reporting Dashboard Refresh',
        'description' => 'A finished project focused on clearer reporting and better internal visibility.',
        'status' => 'completed',
    ]);

    $this->get('/now')
        ->assertSuccessful()
        ->assertSee('Now / Brag page')
        ->assertSee('Current Client Portal')
        ->assertSee('Reporting Dashboard Refresh')
        ->assertSee('Intermediate to Advanced SQL')
        ->assertSee('725');
});

test('now page highlights ai work, reading, side projects and goals', function () {
    $this->get('/now')
        ->assertSuccessful()
        ->assertSee('AI-powered development')
        ->assertSee('A 3D world for running a team of agents')
        ->assertSee('images/now/office-floor.jpg')
        ->assertSee('Engineering Management for the Rest of Us')
        ->assertSee('Hedgehog camera')
        ->assertSee('Run the Brighton Marathon')
        ->assertDontSee('Still to personalise');
});

test('now page explains itself around growth, not hiring managers', function () {
    $description = "What I'm building now and where I'm deliberately investing in growth: Laravel builds, AI-powered workflows, clear writing and continuous learning.";

    $this->get('/now')
        ->assertSuccessful()
        ->assertSee('// Why this page exists', false)
        ->assertSee('A living snapshot of where I am deliberately investing in growth')
        ->assertSee('<meta name="description" content="'.e($description).'">', false)
        ->assertSee('<meta property="og:description" content="'.e($description).'">', false)
        ->assertSee('<meta name="twitter:description" content="'.e($description).'">', false)
        ->assertDontSee('hiring manager');
});

test('now page images exist as jpegs', function () {
    $html = $this->get('/now')->getContent();

    preg_match_all('#images/now/([a-z-]+\.jpg)#', $html, $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach (array_unique($matches[1]) as $file) {
        $path = public_path('images/now/'.$file);

        expect($path)->toBeFile()
            ->and(getimagesize($path)['mime'])->toBe('image/jpeg');
    }
});

test('brag page redirects to now page', function () {
    $this->get('/brag')->assertRedirect('/now');
});

test('contact page renders', function () {
    $this->get('/contact')->assertSuccessful();
});

test('privacy policy page renders', function () {
    $this->get('/privacy-policy')->assertSuccessful();
});

test('tools page renders', function () {
    $this->get('/tools')->assertSuccessful();
});

test('tools page shows tools from database', function () {
    Tool::factory()->create(['title' => 'Running Pace Calculator', 'url' => '/run-tools']);

    Livewire::test(Tools::class)
        ->assertSee('Running Pace Calculator');
});

test('tools page shows empty state when no tools exist', function () {
    Livewire::test(Tools::class)
        ->assertSee('Tools coming soon');
});

test('home page displays tools section', function () {
    Tool::factory()->create(['title' => 'My Handy Tool', 'url' => '/my-tool']);

    Livewire::test(Home::class)
        ->assertSee('My Handy Tool');
});

test('home page renders the aurora hero, ai lab and featured work', function () {
    Project::factory()->create(['title' => 'Aurora Project', 'featured' => true, 'status' => 'completed']);

    $this->get('/')
        ->assertSuccessful()
        ->assertSee('images/home/hero-aurora.webp', false)
        ->assertSee('data-aurora', false)
        ->assertSee('A local AI lab')
        ->assertSee('Life OS')
        ->assertSee('Aurora Project');
});

test('public pages share the aurora layout and live page header', function (string $uri, string $activeLabel) {
    $this->get($uri)
        ->assertSuccessful()
        ->assertSee('theme-aurora', false)
        ->assertSee('data-site-header', false)
        ->assertSee('data-aurora', false)
        ->assertSeeInOrder(['aria-current="page"', $activeLabel], false);
})->with([
    'home' => ['/', 'Home'],
    'now' => ['/now', 'Now'],
    'blog' => ['/blog', 'Blog'],
    'projects' => ['/projects', 'Projects'],
    'tools' => ['/tools', 'Tools'],
    'pace calculator' => ['/run-tools', 'Tools'],
    'race time predictor' => ['/run-tools/race-time-predictor', 'Tools'],
    'split planner' => ['/run-tools/split-planner', 'Tools'],
    'contact' => ['/contact', 'Contact'],
]);

test('privacy policy uses the aurora layout', function () {
    $this->get('/privacy-policy')
        ->assertSuccessful()
        ->assertSee('theme-aurora', false)
        ->assertSee('aurora-prose', false);
});

test('blog post renders in the aurora reading layout', function () {
    $post = BlogPost::factory()->published()->create(['title' => 'A Readable Post']);

    $this->get(route('blog.post', $post))
        ->assertSuccessful()
        ->assertSee('A Readable Post')
        ->assertSee('aurora-prose', false)
        ->assertSee('data-progress', false);
});

test('blog uses the aurora pagination', function () {
    BlogPost::factory()->published()->count(10)->create();

    Livewire::test(Blog::class)
        ->assertSee('next →')
        ->assertSee('1–9 of 10');
});

test('auth pages use the aurora theme', function (string $uri) {
    $this->get($uri)
        ->assertSuccessful()
        ->assertSee('theme-aurora', false)
        ->assertSee('images/home/hero-aurora.webp', false);
})->with(['/login', '/register', '/forgot-password']);

test('home page replays the curated agent sessions and offers the hero video', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('data-agent-replay', false)
        ->assertSee('data-replay-sessions', false)
        ->assertSee('Hero plate on mobile')
        ->assertSee('Stale admin blog list')
        ->assertSee('real transcript, lightly trimmed')
        ->assertSee('data-hero-video', false)
        ->assertSee('images/home/hero-aurora-loop.webm', false);
});

test('footer does not reveal the framework version', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('// Laravel &amp; Livewire', false)
        ->assertDontSee(app()->version());
});

test('curated agent session replays show no failed steps', function () {
    $sessions = glob(resource_path('data/agent-sessions/*.json'));

    expect($sessions)->not->toBeEmpty();

    foreach ($sessions as $path) {
        $session = json_decode(file_get_contents($path), true);

        expect($session['events'])->not->toBeEmpty()
            ->and(collect($session['events'])->where('status', 'error')->all())
            ->toBeEmpty(basename($path).' replays a failed step');
    }
});

test('home page explains each hero plate step for small screens', function () {
    $this->get('/')
        ->assertSuccessful()
        ->assertSee('// the recipe, step by step', false)
        ->assertSeeInOrder([
            'Load a fast image model onto the local GPU.',
            'Draft the fjord and night sky from a text prompt.',
            'Animate the still into a seamless looping video.',
            'The result: the sky behind the top of this page.',
        ])
        ->assertSee('Latent upscale');
});
