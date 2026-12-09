<?php

use App\Models\BlogPost;
use App\Models\User;
use App\Models\UserBlogView;
use App\Support\ViewCounter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

const BROWSER_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15';

function visitPost(BlogPost $post, ?string $userAgent = BROWSER_UA, string $ip = '203.0.113.7')
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => $userAgent ?? ''])
        ->get(route('blog.post', $post))
        ->assertSuccessful();
}

/** A saved user that the app treats as the admin. */
function viewCountingAdmin(): User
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

test('a browser visit counts once', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    visitPost($post);

    expect($post->fresh()->views)->toBe(1)
        ->and(UserBlogView::count())->toBe(1);
});

test('bots, crawlers and link previewers are not counted', function (string $userAgent) {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    visitPost($post, $userAgent);

    expect($post->fresh()->views)->toBe(0)
        ->and(UserBlogView::count())->toBe(0);
})->with([
    'googlebot' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
    'bing' => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
    'yahoo slurp' => 'Mozilla/5.0 (compatible; Yahoo! Slurp; http://help.yahoo.com/help/us/ysearch/slurp)',
    'facebook' => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
    'linkedin' => 'LinkedInBot/1.0 (compatible; Mozilla/5.0; Apache-HttpClient +http://www.linkedin.com)',
    'slack' => 'Slackbot-LinkExpanding 1.0 (+https://api.slack.com/robots)',
    'whatsapp' => 'WhatsApp/2.23.20.0',
    'discord' => 'Mozilla/5.0 (compatible; Discordbot/2.0; +https://discordapp.com)',
    'twitter' => 'Twitterbot/1.0',
    'headless chrome' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/120.0.0.0 Safari/537.36',
    'curl' => 'curl/8.4.0',
    'python requests' => 'python-requests/2.31.0',
]);

test('requests with no user agent are not counted', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    visitPost($post, null);

    expect($post->fresh()->views)->toBe(0)
        ->and(UserBlogView::count())->toBe(0);
});

test('the same visitor counts once within the window and again after it', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    visitPost($post);
    visitPost($post);

    expect($post->fresh()->views)->toBe(1)
        ->and(UserBlogView::count())->toBe(1);

    $this->travel(ViewCounter::WINDOW_MINUTES + 1)->minutes();

    visitPost($post);

    expect($post->fresh()->views)->toBe(2)
        ->and(UserBlogView::count())->toBe(2);
});

test('different visitors and different posts are counted separately', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);
    $other = BlogPost::factory()->published()->create(['views' => 0]);

    visitPost($post, ip: '203.0.113.7');
    visitPost($post, ip: '198.51.100.20');
    visitPost($other, ip: '203.0.113.7');

    expect($post->fresh()->views)->toBe(2)
        ->and($other->fresh()->views)->toBe(1);
});

test('signed-in readers are counted with their user id', function () {
    $user = User::factory()->create();
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    $this->actingAs($user);
    visitPost($post);

    expect(UserBlogView::sole()->user_id)->toBe($user->id);
});

test('the admin\'s own visits are not counted', function () {
    $post = BlogPost::factory()->published()->create(['views' => 0]);

    $this->actingAs(viewCountingAdmin());
    visitPost($post);

    expect($post->fresh()->views)->toBe(0)
        ->and(UserBlogView::count())->toBe(0);
});

test('the visitor key is a hash, not the raw IP address', function () {
    $request = Request::create('/', server: ['REMOTE_ADDR' => '203.0.113.7', 'HTTP_USER_AGENT' => BROWSER_UA]);

    expect(app(ViewCounter::class)->visitorHash($request))
        ->not->toContain('203.0.113.7')
        ->toHaveLength(64);
});

test('the duplicate report counts repeats within the window and deletes nothing', function () {
    $user = User::factory()->create();
    $post = BlogPost::factory()->published()->create();

    $make = fn (?int $userId, string $at) => UserBlogView::query()->forceCreate([
        'user_id' => $userId,
        'blog_post_id' => $post->id,
        'created_at' => $at,
        'updated_at' => $at,
    ]);

    $make($user->id, '2026-11-01 10:00:00');
    $make($user->id, '2026-11-01 10:10:00'); // repeat
    $make($user->id, '2026-11-01 12:00:00');
    $make(null, '2026-11-01 10:00:00');
    $make(null, '2026-11-01 10:05:00'); // possible guest repeat

    $this->artisan('blog:report-duplicate-views')
        ->expectsOutputToContain('Blog views recorded: 5')
        ->expectsTable(['Kind', 'Rows'], [
            ['Signed-in repeats (same user and post within the window)', 1],
            ['Guest views within the window of another guest view of the same post (upper bound)', 1],
        ])
        ->assertSuccessful();

    expect(UserBlogView::count())->toBe(5);
});
