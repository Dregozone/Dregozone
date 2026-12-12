<?php

use App\Livewire\Admin\BlogPostList;
use App\Models\BlogPost;
use App\Models\NowPage;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.stats.token' => 'secret-token']);
    // 13 Oct 2026, 12:00 UTC (13:00 in London)
    $this->travelTo(now()->setDate(2026, 10, 13)->setTime(12, 0));
});

function freshnessStats()
{
    return test()->getJson('/api/stats/daily', ['Authorization' => 'Bearer secret-token'])->assertOk();
}

test('the stats report no posts and no /now update when there are none', function () {
    NowPage::query()->delete();

    freshnessStats()
        ->assertJsonPath('days_since_last_post', null)
        ->assertJsonPath('scheduled_posts', 0)
        ->assertJsonPath('draft_posts', 0)
        ->assertJsonPath('days_since_now_updated', null);
});

test('the stats count days since the latest live post, ignoring drafts and scheduled posts', function () {
    BlogPost::factory()->published()->create(['published_at' => '2026-09-01 10:00:00']);
    BlogPost::factory()->published()->create(['published_at' => '2026-10-03 09:00:00']);
    BlogPost::factory()->published()->create(['published_at' => '2026-10-20 09:00:00']); // scheduled
    BlogPost::factory()->published()->create(['published_at' => '2026-12-01 09:00:00']); // scheduled
    BlogPost::factory()->draft()->create();

    freshnessStats()
        ->assertJsonPath('days_since_last_post', 10)
        ->assertJsonPath('scheduled_posts', 2)
        ->assertJsonPath('draft_posts', 1);
});

test('a post that went live today is zero days old', function () {
    BlogPost::factory()->published()->create(['published_at' => '2026-10-13 07:00:00']);

    freshnessStats()->assertJsonPath('days_since_last_post', 0);
});

test('days are counted in London calendar days', function () {
    // 23:30 UTC on 11 Oct is 00:30 on 12 Oct in London (BST): one day ago, not two.
    BlogPost::factory()->published()->create(['published_at' => '2026-10-11 23:30:00']);

    freshnessStats()->assertJsonPath('days_since_last_post', 1);
});

test('the stats count days since /now was updated, from the same date the page shows', function () {
    NowPage::current()->update(['last_updated_at' => '2026-09-28 15:00:00']);

    freshnessStats()->assertJsonPath('days_since_now_updated', 15);

    $this->get('/now')
        ->assertSuccessful()
        ->assertSee('data-now-last-updated', false)
        ->assertSeeText('Last updated 28 September 2026');
});

test('the freshness fields are current even when an earlier day is requested', function () {
    BlogPost::factory()->published()->create(['published_at' => '2026-10-03 09:00:00']);

    test()->getJson('/api/stats/daily?date=2026-01-01', ['Authorization' => 'Bearer secret-token'])
        ->assertOk()
        ->assertJsonPath('date', '2026-01-01')
        ->assertJsonPath('days_since_last_post', 10);
});

test('a scheduled post is not live and is flagged as scheduled', function () {
    $scheduled = BlogPost::factory()->published()->create(['published_at' => '2026-12-03 09:00:00']);
    $live = BlogPost::factory()->published()->create(['published_at' => '2026-10-01 09:00:00']);
    $draft = BlogPost::factory()->draft()->create();

    expect($scheduled->isScheduled())->toBeTrue()
        ->and($live->isScheduled())->toBeFalse()
        ->and($draft->isScheduled())->toBeFalse()
        ->and(BlogPost::scheduled()->pluck('id')->all())->toBe([$scheduled->id])
        ->and(BlogPost::published()->pluck('id')->all())->toBe([$live->id]);
});

describe('admin blog list', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));
    });

    test('shows a scheduled badge with the go-live date', function () {
        BlogPost::factory()->published()->create(['title' => 'Future Post', 'published_at' => '2026-12-03 09:00:00']);
        BlogPost::factory()->published()->create(['title' => 'Live Post', 'published_at' => '2026-10-01 09:00:00']);

        Livewire::test(BlogPostList::class)
            ->assertSeeHtml('data-scheduled-badge')
            ->assertSee('Scheduled · goes live 3 Dec')
            ->assertSee('Future Post')
            ->assertSee('Live Post');
    });

    test('a scheduled post links to its preview rather than the public page', function () {
        $post = BlogPost::factory()->published()->create(['published_at' => '2026-12-03 09:00:00']);

        Livewire::test(BlogPostList::class)
            ->assertSeeHtml(route('admin.blog.preview', $post->id))
            ->assertDontSeeHtml('href="'.route('blog.post', $post).'"');
    });

    test('filters to scheduled posts', function () {
        BlogPost::factory()->published()->create(['title' => 'Future Post', 'published_at' => '2026-12-03 09:00:00']);
        BlogPost::factory()->published()->create(['title' => 'Live Post', 'published_at' => '2026-10-01 09:00:00']);
        BlogPost::factory()->draft()->create(['title' => 'Draft Post']);

        Livewire::test(BlogPostList::class)
            ->set('status', 'scheduled')
            ->assertSee('Future Post')
            ->assertDontSee('Live Post')
            ->assertDontSee('Draft Post');
    });

    test('the published filter shows live posts only', function () {
        BlogPost::factory()->published()->create(['title' => 'Future Post', 'published_at' => '2026-12-03 09:00:00']);
        BlogPost::factory()->published()->create(['title' => 'Live Post', 'published_at' => '2026-10-01 09:00:00']);

        Livewire::test(BlogPostList::class)
            ->set('status', 'published')
            ->assertSee('Live Post')
            ->assertDontSee('Future Post');
    });

    test('the draft filter shows drafts only', function () {
        BlogPost::factory()->published()->create(['title' => 'Live Post', 'published_at' => '2026-10-01 09:00:00']);
        BlogPost::factory()->draft()->create(['title' => 'Draft Post']);

        Livewire::test(BlogPostList::class)
            ->set('status', 'draft')
            ->assertSee('Draft Post')
            ->assertDontSee('Live Post');
    });

    test('shows the freshness strip', function () {
        BlogPost::factory()->published()->create(['published_at' => '2026-10-03 09:00:00']);
        BlogPost::factory()->published()->create(['published_at' => '2026-12-03 09:00:00']);
        BlogPost::factory()->draft()->count(2)->create();
        NowPage::current()->update(['last_updated_at' => '2026-10-12 09:00:00']);

        Livewire::test(BlogPostList::class)
            ->assertSeeHtml('data-freshness')
            ->assertSeeInOrder(['Last post', '10 days ago', '/now updated', '1 day ago', 'Scheduled', '1', 'Drafts', '2']);
    });

    test('the freshness strip copes with no posts at all', function () {
        NowPage::query()->delete();

        Livewire::test(BlogPostList::class)
            ->assertSeeInOrder(['Last post', 'never', '/now updated', 'never']);
    });
});

test('the database backup is scheduled nightly on one server without overlapping', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => str_contains($event->command, 'backup:email-db'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('15 3 * * *')
        ->and($event->timezone)->toBe('Europe/London')
        ->and($event->onOneServer)->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue();
});
