<?php

use App\Models\BlogPost;
use App\Models\Tool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

dataset('running tools', [
    'pace calculator' => ['run-tools', 'pages::run-tools.page'],
    'race time predictor' => ['run-tools.race-time-predictor', 'pages::run-tools.race-time-predictor'],
    'split planner' => ['run-tools.split-planner', 'pages::run-tools.split-planner'],
]);

function runToolsMigration(): object
{
    return require database_path('migrations/2026_12_26_000001_add_race_time_predictor_and_split_planner_tools.php');
}

test('a shared pace link opens with the result calculated', function () {
    $this->get('/run-tools?km=10&m=0&h=0&min=50&s=0&unit=km')
        ->assertSuccessful()
        ->assertSee('05:00 per km')
        ->assertSee('Copy link');

    $this->get('/run-tools?km=10&min=50&unit=miles')->assertSee('08:03 per mile');
});

test('a shared predictor link opens with the predictions', function () {
    $this->get('/run-tools/race-time-predictor?km=10&min=50')
        ->assertSuccessful()
        ->assertSeeInOrder(['5K', '23:59', '10K', '50:00', 'Half marathon', '1:50:19', 'Marathon', '3:50:01'])
        ->assertSee('These are estimates');
});

test('a shared split plan link opens with the table', function () {
    $this->get('/run-tools/split-planner?km=42&m=195&h=3&min=45&unit=km&faster=2')
        ->assertSuccessful()
        ->assertSee('5:20 per km')
        ->assertSee('First half 1:53:38, second half 1:51:22.')
        ->assertSeeInOrder(['42.195', '(last 0.195)', '3:45:00']);
});

test('the copy link reproduces the inputs and the result', function (string $route, string $component) {
    $url = Livewire::test($component)
        ->set('distanceKm', 21)
        ->set('distanceM', 97)
        ->set('timeHours', 1)
        ->set('timeMinutes', '')
        ->set('timeSecs', 30)
        ->call('calculate')
        ->assertHasNoErrors()
        ->get('shareUrl');

    expect($url)->toStartWith(route($route).'?km=21&m=97&h=1&min=0&s=30');

    $this->get($url)->assertSuccessful()->assertSee($url)->assertDontSee('awaiting input');
})->with('running tools');

test('a page opened without inputs waits for them', function (string $route) {
    $this->get(route($route))
        ->assertSuccessful()
        ->assertSee('awaiting input')
        ->assertDontSee('Copy link')
        ->assertDontSee('greater than zero');
})->with('running tools');

test('unusable input shows an error instead of a result', function (string $route, string $component, array $input, string $field) {
    Livewire::test($component)
        ->set(['distanceKm' => 10, 'timeMinutes' => 50, ...$input])
        ->call('calculate')
        ->assertHasErrors($field)
        ->assertSet('shareUrl', '');
})->with('running tools')->with([
    'zero distance' => [['distanceKm' => 0], 'distanceKm'],
    'empty distance' => [['distanceKm' => ''], 'distanceKm'],
    'negative distance' => [['distanceM' => -5], 'distanceM'],
    'distance over the limit' => [['distanceKm' => 501], 'distanceKm'],
    'zero time' => [['timeMinutes' => 0], 'timeHours'],
    'negative time' => [['timeSecs' => -1], 'timeSecs'],
    'fraction' => [['distanceKm' => '42.195'], 'distanceKm'],
]);

test('a broken link still opens the page, saying what is wrong', function (string $route) {
    $this->get(route($route, ['km' => 0, 'min' => 50]))->assertSuccessful()->assertSee('Enter a distance greater than zero.');
    $this->get(route($route, ['km' => 'abc', 'min' => 50]))->assertSuccessful()->assertSee('Use whole numbers only.');
    $this->get(route($route).'?km[]=10&min=50')->assertSuccessful()->assertSee('awaiting input');
})->with('running tools');

test('unknown options are rejected', function () {
    $this->get('/run-tools?km=10&min=50&unit=furlongs')->assertSuccessful()->assertSee('Choose one of the options.');
    $this->get('/run-tools/split-planner?km=10&min=50&faster=99')->assertSuccessful()->assertSee('Choose one of the options.');
});

test('changing an input clears the old result', function (string $route, string $component) {
    Livewire::test($component)
        ->set(['distanceKm' => 10, 'timeMinutes' => 50])
        ->call('calculate')
        ->assertSee('Copy link')
        ->call('valueChanged')
        ->assertDontSee('Copy link')
        ->assertSee('awaiting input');
})->with('running tools');

test('each tool has its own title', function (string $path, string $title) {
    $this->get($path)->assertSee("<title>Anders Learmonth — {$title}</title>", false);
})->with([
    ['/run-tools', 'Pace Calculator'],
    ['/run-tools/race-time-predictor', 'Race Time Predictor'],
    ['/run-tools/split-planner', 'Split Planner'],
]);

test('tool pages link to /now and the latest live post', function (string $route) {
    BlogPost::factory()->create(['title' => 'Older post', 'status' => 'published', 'published_at' => now()->subWeek()]);
    $latest = BlogPost::factory()->create(['title' => 'Newest post', 'status' => 'published', 'published_at' => now()->subDay()]);
    BlogPost::factory()->create(['title' => 'Scheduled post', 'status' => 'published', 'published_at' => now()->addDay()]);

    $this->get(route($route))
        ->assertSee('Made by Anders')
        ->assertSee('<a href="'.route('now').'" class="text-ink underline', false)
        ->assertSee('<a href="'.route('blog.post', $latest).'"', false)
        ->assertSee('Newest post')
        ->assertDontSee('Older post')
        ->assertDontSee('Scheduled post');
})->with('running tools');

test('the footer link can be set in config', function () {
    BlogPost::factory()->published()->create(['title' => 'Newest post']);
    config(['tools.footer_link' => ['label' => 'about my projects', 'url' => 'https://example.com/projects']]);

    $this->get('/run-tools')
        ->assertSee('<a href="https://example.com/projects"', false)
        ->assertSee('about my projects')
        ->assertDontSee('Newest post');
});

test('the footer still works with no posts', function () {
    $this->get('/run-tools')->assertSuccessful()->assertSee('Made by Anders')->assertDontSee('or read');
});

test('the migration lists the new tools after the existing ones, once', function () {
    Tool::factory()->create(['title' => 'Running Pace Calculator', 'url' => '/run-tools', 'order' => 4]);

    runToolsMigration()->up();
    runToolsMigration()->up();

    expect(Tool::ordered()->pluck('order', 'title')->all())
        ->toBe(['Running Pace Calculator' => 4, 'Race Time Predictor' => 5, 'Split Planner' => 6]);

    $this->get('/tools')
        ->assertSee('href="/run-tools/race-time-predictor"', false)
        ->assertSee('href="/run-tools/split-planner"', false);

    runToolsMigration()->down();

    expect(Tool::pluck('url')->all())->toBe(['/run-tools']);
});

test('the migration leaves a database without tools empty', function () {
    runToolsMigration()->up();

    expect(Tool::count())->toBe(0);
});
