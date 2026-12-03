<?php

use App\Livewire\Admin\NowPageEditor;
use App\Models\NowItem;
use App\Models\NowPage;
use App\Models\User;
use App\Support\NowContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function nowEditorAdmin(): User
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

test('the migration seeds every section with the content /now had', function () {
    $sections = NowContent::sections();

    expect(array_map('count', $sections))->toBe([
        'aiHighlights' => 4,
        'lifeOsStats' => 3,
        'lifeOsImages' => 5,
        'strengths' => 4,
        'courseEntries' => 7,
        'readingList' => 3,
        'sideProjects' => 5,
        'goals' => 3,
    ])
        ->and($sections['aiHighlights'][0])->toBe([
            'title' => 'Local models on my own GPU',
            'description' => 'Hand-picked models run locally through Ollama and LM Studio, so routine development and experimentation cost nothing per token.',
        ])
        ->and($sections['courseEntries'][1]['notes'])->toBe('Getting the most out of SQLite in production Laravel apps.')
        ->and($sections['goals'][0]['title'])->toBe('Run the Brighton Marathon')
        ->and($sections['sideProjects'][4]['description'])->toBe('A wildlife camera for the garden\'s night-time visitors.')
        ->and(NowContent::lastUpdatedAt()->toDateString())->toBe('2026-11-27');
});

test('/now still shows the same content, including the wording from #86', function () {
    $this->get('/now')
        ->assertOk()
        ->assertSee('Local models on my own GPU')
        ->assertSee('Multi-level AI workflows')
        ->assertSee('agents running at once')
        ->assertSee('images/now/home-desktop.jpg')
        ->assertSee('At home, the two-monitor desk runs live desktop apps.')
        ->assertSee('Communication through writing')
        ->assertSee('Consistent self-driven learning')
        ->assertSee('Eloquent Performance Patterns')
        ->assertSee('Intermediate to Advanced SQL')
        ->assertSee('Getting Real')
        ->assertSee('The Burning Edge')
        ->assertSee('Raspberry Pi')
        ->assertSee('Hedgehog camera')
        ->assertSee('April 2027')
        ->assertSee('Lead a larger development team')
        ->assertSee('Automation and systems thinking, drawing on Agile, Lean and Six Sigma, to remove friction and help teams ship more.')
        ->assertSee('Last updated')
        ->assertSee('27 November 2026');
});

test('non-admins get 403 and guests are sent to log in', function () {
    $this->get(route('admin.now.edit'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.now.edit'))
        ->assertForbidden();
});

test('the admin sees the editor with the current items', function () {
    $this->actingAs(nowEditorAdmin())
        ->get(route('admin.now.edit'))
        ->assertOk()
        ->assertSee('Now page')
        ->assertSee('Run the Brighton Marathon')
        ->assertSee('Save now page');
});

test('the admin can edit, add, reorder and remove items, and the changes appear on /now', function () {
    $this->travelTo(now()->setDate(2026, 12, 2)->setTime(10, 0));
    $this->actingAs(nowEditorAdmin());

    Livewire::test(NowPageEditor::class)
        ->set('sections.goals.0.title', 'Run the Brighton Marathon in under four hours')
        ->call('addItem', 'readingList')
        ->set('sections.readingList.3.title', 'A Philosophy of Software Design')
        ->set('sections.readingList.3.author', 'John Ousterhout')
        ->set('sections.readingList.3.reason', 'Keeping complexity down.')
        ->call('moveUp', 'readingList', 3)
        ->call('removeItem', 'sideProjects', 0)
        ->call('moveDown', 'goals', 0)
        ->call('save')
        ->assertHasNoErrors();

    $sections = NowContent::sections();

    expect(array_column($sections['readingList'], 'title'))->toBe([
        'Engineering Management for the Rest of Us', 'Getting Real', 'A Philosophy of Software Design', 'The Burning Edge',
    ])
        ->and(array_column($sections['sideProjects'], 'title'))->not->toContain('Raspberry Pi')
        ->and($sections['goals'][1]['title'])->toBe('Run the Brighton Marathon in under four hours')
        ->and($sections['goals'][0]['title'])->toBe('Lead a larger development team')
        ->and(NowPage::sole()->last_updated_at->toDateString())->toBe('2026-12-02');

    $this->get('/now')
        ->assertSee('A Philosophy of Software Design')
        ->assertSee('Run the Brighton Marathon in under four hours')
        ->assertDontSee('Raspberry Pi')
        ->assertSee('2 December 2026')
        ->assertSeeInOrder(['Lead a larger development team', 'Run the Brighton Marathon in under four hours']);
});

test('saving with a missing field shows an error and changes nothing', function () {
    $this->actingAs(nowEditorAdmin());
    $before = NowItem::count();

    Livewire::test(NowPageEditor::class)
        ->call('addItem', 'goals')
        ->set('sections.goals.3.title', 'Half-finished goal')
        ->call('save')
        ->assertHasErrors(['sections.goals.3.label', 'sections.goals.3.description']);

    expect(NowItem::count())->toBe($before)
        ->and(NowContent::lastUpdatedAt()->toDateString())->toBe('2026-11-27');
});

test('unknown sections and fields are ignored', function () {
    $this->actingAs(nowEditorAdmin());

    Livewire::test(NowPageEditor::class)
        ->call('addItem', 'notASection')
        ->set('sections.goals.0.extra', 'sneaky')
        ->call('save')
        ->assertHasNoErrors();

    expect(NowItem::query()->where('section', 'notASection')->exists())->toBeFalse()
        ->and(NowContent::sections()['goals'][0])->not->toHaveKey('extra');
});

test('a non-admin cannot save, even by calling the action directly', function () {
    $this->actingAs(User::factory()->create());
    $before = NowContent::sections();

    Livewire::test(NowPageEditor::class)
        ->set('sections.goals.0.title', 'Hijacked')
        ->call('save')
        ->assertForbidden();

    expect(NowContent::sections())->toBe($before);
});
