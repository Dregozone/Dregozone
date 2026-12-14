<?php

use App\Livewire\Admin\ToolForm;
use App\Livewire\Admin\ToolList;
use App\Models\Tool;
use App\Models\UploadedImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function toolAdmin(): User
{
    return User::factory()->create(['email' => 'aclearmonth@gmail.com']);
}

test('guests are redirected to login from tool admin routes', function () {
    $tool = Tool::factory()->create();

    $this->get('/admin/tools')->assertRedirect('/login');
    $this->get('/admin/tools/create')->assertRedirect('/login');
    $this->get("/admin/tools/{$tool->id}/edit")->assertRedirect('/login');
});

test('non-admin users are forbidden from tool admin routes', function () {
    $tool = Tool::factory()->create();
    $this->actingAs(User::factory()->create(['email' => 'user@example.com']));

    $this->get('/admin/tools')->assertForbidden();
    $this->get('/admin/tools/create')->assertForbidden();
    $this->get("/admin/tools/{$tool->id}/edit")->assertForbidden();
});

test('admin can view the tool list, create and edit pages', function () {
    $tool = Tool::factory()->create(['title' => 'Pace Calculator']);
    $this->actingAs(toolAdmin());

    $this->get('/admin/tools')->assertSuccessful()->assertSee('Pace Calculator');
    $this->get('/admin/tools/create')->assertSuccessful();
    $this->get("/admin/tools/{$tool->id}/edit")->assertSuccessful()->assertSee('Pace Calculator');
});

test('editing a tool that does not exist is a 404', function () {
    $this->actingAs(toolAdmin());

    $this->get('/admin/tools/999/edit')->assertNotFound();
});

test('tool list is in set order by default', function () {
    $this->actingAs(toolAdmin());

    Tool::factory()->create(['title' => 'Third Tool', 'order' => 3]);
    Tool::factory()->create(['title' => 'First Tool', 'order' => 1]);
    Tool::factory()->create(['title' => 'Second Tool', 'order' => 2]);

    Livewire::test(ToolList::class)
        ->assertSeeInOrder(['First Tool', 'Second Tool', 'Third Tool']);
});

test('tool list can sort by title', function () {
    $this->actingAs(toolAdmin());

    Tool::factory()->create(['title' => 'Zebra Tool', 'order' => 1]);
    Tool::factory()->create(['title' => 'Alpha Tool', 'order' => 2]);

    Livewire::test(ToolList::class)
        ->set('sortBy', 'title')
        ->assertSeeInOrder(['Alpha Tool', 'Zebra Tool']);
});

test('tool list can search by title and description', function () {
    $this->actingAs(toolAdmin());

    Tool::factory()->create(['title' => 'Pace Calculator', 'description' => 'Work out running pace.']);
    Tool::factory()->create(['title' => 'Unit Converter', 'description' => 'Convert between kilometres and miles.']);

    Livewire::test(ToolList::class)
        ->set('search', 'Pace')
        ->assertSee('Pace Calculator')
        ->assertDontSee('Unit Converter');

    Livewire::test(ToolList::class)
        ->set('search', 'kilometres')
        ->assertSee('Unit Converter')
        ->assertDontSee('Pace Calculator');
});

test('tool can be deleted from the list', function () {
    $this->actingAs(toolAdmin());

    $tool = Tool::factory()->create();

    Livewire::test(ToolList::class)
        ->call('deleteTool', $tool->id);

    expect(Tool::find($tool->id))->toBeNull();
});

test('tool can be created', function () {
    $this->actingAs(toolAdmin());

    Livewire::test(ToolForm::class)
        ->set('title', 'Pace Calculator')
        ->set('description', 'Work out your running pace from a time and distance.')
        ->set('url', '/run-tools')
        ->set('order', 2)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.tools.index'));

    $tool = Tool::firstWhere('title', 'Pace Calculator');

    expect($tool)->not->toBeNull()
        ->and($tool->url)->toBe('/run-tools')
        ->and($tool->order)->toBe(2)
        ->and($tool->image_id)->toBeNull();
});

test('tool can be created with an image from the library', function () {
    $this->actingAs(toolAdmin());

    $image = UploadedImage::create([
        'imageable_type' => 'library',
        'imageable_id' => 0,
        'base64_data' => 'data:image/png;base64,SOMEDATA',
    ]);

    Livewire::test(ToolForm::class)
        ->set('title', 'Pace Calculator')
        ->set('description', 'Work out your running pace from a time and distance.')
        ->set('url', '/run-tools')
        ->set('pendingImageId', $image->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Tool::firstWhere('title', 'Pace Calculator')->image_id)->toBe($image->id);
});

test('tool form validates its fields', function () {
    $this->actingAs(toolAdmin());

    Livewire::test(ToolForm::class)
        ->set('title', 'ab')
        ->set('description', 'too short')
        ->set('url', '')
        ->set('order', -1)
        ->call('save')
        ->assertHasErrors([
            'title' => 'min',
            'description' => 'min',
            'url' => 'required',
            'order' => 'min',
        ]);

    expect(Tool::count())->toBe(0);
});

test('tool form loads an existing tool and saves changes', function () {
    $this->actingAs(toolAdmin());

    $tool = Tool::factory()->create([
        'title' => 'Old Title',
        'description' => 'The original description.',
        'url' => '/old',
        'order' => 1,
    ]);

    Livewire::test(ToolForm::class, ['toolId' => $tool->id])
        ->assertSet('isEditing', true)
        ->assertSet('title', 'Old Title')
        ->assertSet('url', '/old')
        ->set('title', 'New Title')
        ->set('order', 5)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.tools.index'));

    $tool->refresh();

    expect($tool->title)->toBe('New Title')
        ->and($tool->order)->toBe(5)
        ->and(Tool::count())->toBe(1);
});

test('public tools page lists tools in their set order', function () {
    Tool::factory()->create(['title' => 'Third Tool', 'order' => 3]);
    Tool::factory()->create(['title' => 'First Tool', 'order' => 1]);
    Tool::factory()->create(['title' => 'Second Tool', 'order' => 2]);

    $this->get('/tools')
        ->assertSuccessful()
        ->assertSeeInOrder(['First Tool', 'Second Tool', 'Third Tool']);
});

test('public tools page breaks order ties by title', function () {
    Tool::factory()->create(['title' => 'Beta Tool', 'order' => 1]);
    Tool::factory()->create(['title' => 'Alpha Tool', 'order' => 1]);

    $this->get('/tools')
        ->assertSuccessful()
        ->assertSeeInOrder(['Alpha Tool', 'Beta Tool']);
});
