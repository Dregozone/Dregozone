<?php

use App\Livewire\Admin\BlogPostForm;
use App\Models\BlogPost;
use App\Models\Tag;
use App\Models\User;
use App\Support\DraftAssistant\DraftAssistant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();

    config()->set('services.ai_assist', [
        'url' => 'http://ai.test/v1',
        'model' => 'llama3.1',
        'key' => null,
        'timeout' => 5,
    ]);

    Tag::createFromName('Laravel');
    Tag::createFromName('AI');
    Tag::createFromName('Testing');
});

function draftAssistantAdmin(): User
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

/** @param  array<string, mixed>|string  $content */
function fakeModelReply(array|string $content): void
{
    Http::fake([
        'ai.test/*' => Http::response([
            'choices' => [['message' => ['role' => 'assistant', 'content' => is_string($content) ? $content : json_encode($content)]]],
        ]),
    ]);
}

function draftForm(): Testable
{
    test()->actingAs(draftAssistantAdmin());

    return Livewire::test(BlogPostForm::class)
        ->set('title', 'Testing Laravel with a local model')
        ->set('excerpt', 'My own excerpt, written by hand.')
        ->set('content', '<p>'.str_repeat('How I test Laravel apps with a local model. ', 10).'</p>');
}

test('the suggest button is hidden when the assistant is not configured', function () {
    config()->set('services.ai_assist.url', null);

    draftForm()->assertDontSee('Draft assistant')->assertDontSee('Suggest');

    config()->set('services.ai_assist.url', 'http://ai.test/v1');

    draftForm()->assertSee('Draft assistant');
});

test('suggestions appear without changing any field', function () {
    fakeModelReply([
        'excerpt' => 'How I test Laravel apps against a model running on my own desk.',
        'tags' => ['laravel', 'Local AI', 'testing', 'AI', 'Pest', 'Extra'],
        'social_description' => 'Testing Laravel with a local model: what worked and what did not.',
    ]);

    $tagsBefore = Tag::count();

    draftForm()
        ->call('suggest')
        ->assertSet('suggestionError', null)
        ->assertSet('suggestions.excerpt', 'How I test Laravel apps against a model running on my own desk.')
        ->assertSet('suggestions.tags', ['Laravel', 'Testing', 'AI', 'Local AI', 'Pest'])
        ->assertSet('excerpt', 'My own excerpt, written by hand.')
        ->assertSet('tags', [])
        ->assertSee('Testing Laravel with a local model: what worked and what did not.')
        ->assertSee('Use this');

    expect(BlogPost::count())->toBe(0)
        ->and(Tag::count())->toBe($tagsBefore);

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'http://ai.test/v1/chat/completions'
            && $request['model'] === 'llama3.1'
            && $request['response_format']['type'] === 'json_schema'
            && str_contains($request['messages'][0]['content'], 'Existing tags: ') && str_contains($request['messages'][0]['content'], 'Laravel')
            && ! str_contains($request['messages'][1]['content'], '<p>');
    });
});

test('"Use this" fills the excerpt and tags, and new tags are created only on save', function () {
    fakeModelReply([
        'excerpt' => 'A suggested excerpt that is long enough.',
        'tags' => ['Laravel', 'Local AI', 'Testing'],
        'social_description' => 'Share me.',
    ]);

    $form = draftForm()
        ->set('tags', ['AI'])
        ->call('suggest')
        ->call('useSuggestedExcerpt')
        ->assertSet('excerpt', 'A suggested excerpt that is long enough.')
        ->call('useSuggestedTags')
        ->assertSet('tags', ['AI', 'Laravel', 'Testing', 'Local AI']);

    expect(Tag::where('name', 'Local AI')->exists())->toBeFalse();

    $form->call('save')->assertHasNoErrors();

    expect(BlogPost::sole()->tags)->toBe(['AI', 'Laravel', 'Testing', 'Local AI'])
        ->and(Tag::where('name', 'Local AI')->exists())->toBeTrue();
});

test('a long excerpt is cut to 180 characters and a fenced reply is accepted', function () {
    fakeModelReply("Here you go:\n```json\n".json_encode([
        'excerpt' => str_repeat('word ', 80),
        'tags' => ['Laravel'],
        'social_description' => 'Share me.',
    ])."\n```");

    $form = draftForm()->call('suggest')->assertSet('suggestionError', null);

    expect(mb_strlen($form->get('suggestions.excerpt')))->toBeLessThanOrEqual(DraftAssistant::EXCERPT_MAX);
});

test('bad replies show an error and change nothing', function (array|string $reply) {
    fakeModelReply($reply);

    draftForm()
        ->call('suggest')
        ->assertSet('suggestions', null)
        ->assertSet('suggestionError', 'The model replied, but not with suggestions I could use. Try again.')
        ->assertSet('excerpt', 'My own excerpt, written by hand.')
        ->assertSet('tags', []);
})->with([
    'not json' => 'Sure! Here are some ideas for your post.',
    'missing excerpt' => [['tags' => ['Laravel'], 'social_description' => 'x']],
    'tags not a list' => [['excerpt' => 'x', 'tags' => 'Laravel', 'social_description' => 'x']],
    'empty tags' => [['excerpt' => 'x', 'tags' => [], 'social_description' => 'x']],
]);

test('a failed or unreachable model shows "Couldn\'t reach the model"', function (string $failure) {
    Http::fake(['ai.test/*' => $failure === 'timeout'
        ? fn () => throw new ConnectionException('timed out')
        : Http::response('oops', 500)]);

    draftForm()
        ->call('suggest')
        ->assertSet('suggestions', null)
        ->assertSee("Couldn't reach the model")
        ->assertSet('excerpt', 'My own excerpt, written by hand.');
})->with(['server error', 'timeout']);

test('the api key is sent as a bearer token when set', function () {
    config()->set('services.ai_assist.key', 'test-key');
    fakeModelReply(['excerpt' => 'x', 'tags' => ['AI'], 'social_description' => 'y']);

    draftForm()->call('suggest');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer test-key'));
});

test('suggestions are rate-limited', function () {
    fakeModelReply(['excerpt' => 'x', 'tags' => ['AI'], 'social_description' => 'y']);

    $form = draftForm();

    foreach (range(1, BlogPostForm::SUGGEST_PER_MINUTE) as $i) {
        $form->call('suggest')->assertSet('suggestionError', null);
    }

    $form->call('suggest')->assertSet('suggestions', null);
    expect($form->get('suggestionError'))->toContain('Too many suggestions');
    Http::assertSentCount(BlogPostForm::SUGGEST_PER_MINUTE);
});

test('only the admin can ask for suggestions', function () {
    fakeModelReply(['excerpt' => 'x', 'tags' => ['AI'], 'social_description' => 'y']);

    $this->actingAs(User::factory()->create());

    $this->get(route('admin.blog.create'))->assertForbidden();

    Livewire::test(BlogPostForm::class)->call('suggest')->assertForbidden();

    Http::assertNothingSent();
});
