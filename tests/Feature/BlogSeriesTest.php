<?php

use App\Livewire\Admin\BlogPostForm;
use App\Livewire\Admin\SeriesForm;
use App\Livewire\Admin\SeriesList;
use App\Livewire\Blog;
use App\Models\BlogPost;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function seriesAdmin(): User
{
    return User::factory()->create(['email' => 'aclearmonth@gmail.com']);
}

/**
 * A four-part series: parts 1, 2 and 4 are live; part 3 is a draft and part 5 is scheduled.
 *
 * @return array{series: Series, one: BlogPost, two: BlogPost, three: BlogPost, four: BlogPost, five: BlogPost}
 */
function pipelineSeries(): array
{
    $series = Series::factory()->create(['title' => 'Local AI Pipeline', 'slug' => 'local-ai-pipeline']);

    $part = fn (int $order, string $title, array $state = []) => BlogPost::factory()->published()->create([
        'title' => $title,
        'series_id' => $series->id,
        'series_order' => $order,
        'published_at' => now()->subDays(10 - $order),
        ...$state,
    ]);

    return [
        'series' => $series,
        'two' => $part(2, 'Pipeline Part Two'),
        'one' => $part(1, 'Pipeline Part One'),
        'three' => $part(3, 'Pipeline Part Three Draft', ['status' => 'draft', 'published_at' => null]),
        'four' => $part(4, 'Pipeline Part Four'),
        'five' => $part(5, 'Pipeline Part Five Scheduled', ['published_at' => now()->addWeek()]),
    ];
}

describe('on a post', function () {
    test('a post in a series shows its position and every live part, the current one highlighted', function () {
        ['two' => $two] = pipelineSeries();

        $this->get(route('blog.post', $two))
            ->assertSuccessful()
            ->assertSee('data-series-box', false)
            ->assertSeeText('Part 2 of 3 in')
            ->assertSee(route('blog.series', 'local-ai-pipeline'))
            ->assertSeeInOrder(['Pipeline Part One', 'Pipeline Part Two', 'Pipeline Part Four'])
            ->assertSee('aria-current="page">Pipeline Part Two', false)
            ->assertDontSee('Pipeline Part Three Draft')
            ->assertDontSee('Pipeline Part Five Scheduled');
    });

    test('previous and next link to the live parts either side, skipping unpublished ones', function () {
        ['one' => $one, 'two' => $two, 'four' => $four] = pipelineSeries();

        $this->get(route('blog.post', $two))
            ->assertSee('data-series-pager', false)
            ->assertSee('href="'.route('blog.post', $one).'" rel="prev"', false)
            ->assertSee('href="'.route('blog.post', $four).'" rel="next"', false);
    });

    test('the first part has no previous link and the last live part has no next link', function () {
        ['one' => $one, 'four' => $four] = pipelineSeries();

        $this->get(route('blog.post', $one))
            ->assertSeeText('Part 1 of 3 in')
            ->assertDontSee('rel="prev"', false)
            ->assertSee('rel="next"', false);

        $this->get(route('blog.post', $four))
            ->assertSeeText('Part 3 of 3 in')
            ->assertSee('rel="prev"', false)
            ->assertDontSee('rel="next"', false);
    });

    test('a post outside any series is unchanged', function () {
        pipelineSeries();
        $solo = BlogPost::factory()->published()->create(['title' => 'A Standalone Post']);

        $this->get(route('blog.post', $solo))
            ->assertSuccessful()
            ->assertDontSee('data-series-box', false)
            ->assertDontSee('data-series-pager', false)
            ->assertDontSeeText('Part 1 of');

        expect($solo->seriesNavigation())->toBeNull();
    });

    test('an unpublished part gets no series navigation', function () {
        ['three' => $three, 'five' => $five] = pipelineSeries();

        expect($three->seriesNavigation())->toBeNull()
            ->and($five->seriesNavigation())->toBeNull();
    });

    test('parts without a number come after numbered ones, by publish date', function () {
        $series = Series::factory()->create();
        $unnumbered = BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => null, 'published_at' => now()->subDays(9)]);
        $numbered = BlogPost::factory()->published()->create(['series_id' => $series->id, 'series_order' => 1, 'published_at' => now()->subDay()]);

        expect($series->publishedPosts()->pluck('id')->all())->toBe([$numbered->id, $unnumbered->id]);
    });
});

describe('series page', function () {
    test('lists the live parts in order', function () {
        pipelineSeries();

        $this->get('/blog/series/local-ai-pipeline')
            ->assertSuccessful()
            ->assertSee('Local AI Pipeline')
            ->assertSeeText('3 parts')
            ->assertSeeInOrder(['Pipeline Part One', 'Pipeline Part Two', 'Pipeline Part Four'])
            ->assertDontSee('Pipeline Part Three Draft')
            ->assertDontSee('Pipeline Part Five Scheduled');
    });

    test('a series with no live parts is a 404', function () {
        $series = Series::factory()->create(['slug' => 'coming-soon']);
        BlogPost::factory()->draft()->create(['series_id' => $series->id, 'series_order' => 1]);

        $this->get('/blog/series/coming-soon')->assertNotFound();
        $this->get('/blog/series/no-such-series')->assertNotFound();
    });

    test('is in the sitemap only once it has a live part', function () {
        pipelineSeries();
        $empty = Series::factory()->create(['slug' => 'coming-soon']);

        Cache::flush();

        $this->get('/sitemap.xml')
            ->assertSuccessful()
            ->assertSee(route('blog.series', 'local-ai-pipeline'))
            ->assertDontSee(route('blog.series', $empty));
    });
});

describe('blog filter', function () {
    test('filters the blog to one series, in reading order, live parts only', function () {
        pipelineSeries();
        BlogPost::factory()->published()->create(['title' => 'A Standalone Post']);

        Livewire::test(Blog::class)
            ->set('series', 'local-ai-pipeline')
            ->assertSee('data-active-series', false)
            ->assertSeeInOrder(['Pipeline Part One', 'Pipeline Part Two', 'Pipeline Part Four'])
            ->assertDontSee('A Standalone Post')
            ->assertDontSee('Pipeline Part Three Draft')
            ->assertDontSee('Pipeline Part Five Scheduled');
    });

    test('the filter works from the query string', function () {
        pipelineSeries();
        BlogPost::factory()->published()->create(['title' => 'A Standalone Post']);

        $this->get('/blog?series=local-ai-pipeline')
            ->assertSuccessful()
            ->assertSee('Pipeline Part One')
            ->assertDontSee('A Standalone Post');
    });

    test('an unknown or unpublished series matches nothing', function () {
        pipelineSeries();
        Series::factory()->create(['slug' => 'coming-soon']);

        Livewire::test(Blog::class)
            ->set('series', 'coming-soon')
            ->assertDontSee('Pipeline Part One')
            ->assertSee('No posts found matching your criteria.');
    });

    test('only series with live parts are offered as filters', function () {
        pipelineSeries();
        Series::factory()->create(['title' => 'Unreleased Series']);

        $this->get('/blog')
            ->assertSee('Filter by series')
            ->assertSee('<option value="local-ai-pipeline">Local AI Pipeline</option>', false)
            ->assertDontSee('Unreleased Series');
    });

    test('the blog has no series filter when there are no series', function () {
        BlogPost::factory()->published()->create();

        $this->get('/blog')->assertSuccessful()->assertDontSee('Filter by series');
    });
});

describe('admin', function () {
    test('guests are redirected and non-admins are forbidden', function () {
        $series = Series::factory()->create();

        foreach (['/admin/series', '/admin/series/create', "/admin/series/{$series->id}/edit"] as $path) {
            $this->get($path)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->create(['email' => 'user@example.com']));

        foreach (['/admin/series', '/admin/series/create', "/admin/series/{$series->id}/edit"] as $path) {
            $this->get($path)->assertForbidden();
        }
    });

    test('admin sees the series list with live and total part counts', function () {
        pipelineSeries();
        $this->actingAs(seriesAdmin());

        $this->get('/admin/series')
            ->assertSuccessful()
            ->assertSee('Local AI Pipeline')
            ->assertSee('3 live of 5');
    });

    test('admin can create a series, with the slug made from the title', function () {
        $this->actingAs(seriesAdmin());

        Livewire::test(SeriesForm::class)
            ->set('title', 'Agent Fleet Notes')
            ->assertSet('slug', 'agent-fleet-notes')
            ->set('description', 'How the fleet runs.')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.series.index'));

        expect(Series::firstWhere('slug', 'agent-fleet-notes'))
            ->title->toBe('Agent Fleet Notes')
            ->description->toBe('How the fleet runs.');
    });

    test('series slugs must be unique and titles are required', function () {
        $this->actingAs(seriesAdmin());
        Series::factory()->create(['slug' => 'taken']);

        Livewire::test(SeriesForm::class)
            ->set('title', 'ab')
            ->set('slug', 'taken')
            ->call('save')
            ->assertHasErrors(['title' => 'min', 'slug' => 'unique']);
    });

    test('admin can edit a series and keep its slug', function () {
        $this->actingAs(seriesAdmin());
        $series = Series::factory()->create(['title' => 'Old Title', 'slug' => 'kept-slug']);

        Livewire::test(SeriesForm::class, ['seriesId' => $series->id])
            ->assertSet('isEditing', true)
            ->set('title', 'New Title')
            ->assertSet('slug', 'kept-slug')
            ->call('save')
            ->assertHasNoErrors();

        expect($series->fresh())->title->toBe('New Title')->slug->toBe('kept-slug');
    });

    test('deleting a series keeps its posts, outside any series', function () {
        ['series' => $series, 'one' => $one] = pipelineSeries();
        $this->actingAs(seriesAdmin());

        Livewire::test(SeriesList::class)->call('deleteSeries', $series->id);

        expect(Series::find($series->id))->toBeNull()
            ->and($one->fresh())->not->toBeNull()
            ->and($one->fresh()->series_id)->toBeNull()
            ->and($one->fresh()->series_order)->toBeNull();
    });

    test('the post form puts a post in a series at a position', function () {
        $this->actingAs(seriesAdmin());
        ['series' => $series] = pipelineSeries();

        Livewire::test(BlogPostForm::class)
            ->set('title', 'Pipeline Part Six')
            ->set('excerpt', 'The sixth part of the pipeline series.')
            ->set('content', str_repeat('Content for the sixth part of the series. ', 3))
            ->set('status', 'published')
            ->set('series_id', $series->id)
            ->assertSet('series_order', 6)
            ->call('save')
            ->assertHasNoErrors();

        expect(BlogPost::firstWhere('title', 'Pipeline Part Six'))
            ->series_id->toBe($series->id)
            ->series_order->toBe(6);
    });

    test('the post form loads and clears a post\'s series', function () {
        $this->actingAs(seriesAdmin());
        ['series' => $series, 'two' => $two] = pipelineSeries();

        Livewire::test(BlogPostForm::class, ['postId' => $two->id])
            ->assertSet('series_id', $series->id)
            ->assertSet('series_order', 2)
            ->set('series_id', '')
            ->assertSet('series_order', null)
            ->call('save')
            ->assertHasNoErrors();

        expect($two->fresh())->series_id->toBeNull()->series_order->toBeNull();
    });

    test('the post form validates the series and part number', function () {
        $this->actingAs(seriesAdmin());
        $series = Series::factory()->create();

        $form = fn () => Livewire::test(BlogPostForm::class)
            ->set('title', 'Some Post')
            ->set('excerpt', 'An excerpt long enough.')
            ->set('content', str_repeat('Long enough content for the post. ', 3));

        $form()->set('series_id', 9999)->set('series_order', 1)->call('save')->assertHasErrors(['series_id' => 'exists']);
        $form()->set('series_id', $series->id)->set('series_order', '')->call('save')->assertHasErrors(['series_order' => 'required_with']);
        $form()->set('series_id', $series->id)->set('series_order', 0)->call('save')->assertHasErrors(['series_order' => 'min']);
    });
});
