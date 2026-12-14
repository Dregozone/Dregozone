<?php

use App\Livewire\Admin\ImagePicker;
use App\Models\UploadedImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function libraryImage(string $name): UploadedImage
{
    return UploadedImage::create([
        'name' => $name,
        'imageable_type' => 'library',
        'imageable_id' => 0,
        'base64_data' => 'data:image/png;base64,'.base64_encode($name),
    ]);
}

beforeEach(function () {
    $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));
});

test('the pages that embed the image picker are admin only', function () {
    auth()->logout();

    $this->get('/admin/tools/create')->assertRedirect('/login');

    $this->actingAs(User::factory()->create(['email' => 'user@example.com']));

    $this->get('/admin/tools/create')->assertForbidden();
    $this->get('/admin/projects/create')->assertForbidden();
    $this->get('/admin/blog/create')->assertForbidden();
});

test('image picker lists nothing until it is opened', function () {
    libraryImage('hero-shot.png');

    Livewire::test(ImagePicker::class)
        ->assertViewHas('images', fn ($images) => $images->isEmpty())
        ->assertDontSee('hero-shot.png');
});

test('image picker lists library images when opened, not pending ones', function () {
    libraryImage('hero-shot.png');
    UploadedImage::create([
        'name' => 'pending-upload.png',
        'imageable_type' => 'pending',
        'imageable_id' => 0,
        'base64_data' => 'data:image/png;base64,PENDING',
    ]);

    Livewire::test(ImagePicker::class)
        ->set('open', true)
        ->assertSee('hero-shot.png')
        ->assertDontSee('pending-upload.png');
});

test('image picker filters by search', function () {
    libraryImage('hero-shot.png');
    libraryImage('team-photo.png');

    Livewire::test(ImagePicker::class)
        ->set('open', true)
        ->set('search', 'team')
        ->assertSee('team-photo.png')
        ->assertDontSee('hero-shot.png');
});

test('image picker shows an empty state', function () {
    Livewire::test(ImagePicker::class)
        ->set('open', true)
        ->assertSee('No images in library yet.');

    libraryImage('hero-shot.png');

    Livewire::test(ImagePicker::class)
        ->set('open', true)
        ->set('search', 'nothing-matches')
        ->assertSee('No images match your search.');
});

test('selecting an image sets the bound value and closes the picker', function () {
    $image = libraryImage('hero-shot.png');

    Livewire::test(ImagePicker::class)
        ->set('open', true)
        ->set('search', 'hero')
        ->call('select', $image->id)
        ->assertSet('selectedImageId', $image->id)
        ->assertSet('open', false)
        ->assertSet('search', '')
        ->assertViewHas('selected', fn ($selected) => $selected?->is($image));
});

test('clearing the picker unsets the bound value', function () {
    $image = libraryImage('hero-shot.png');

    Livewire::test(ImagePicker::class, ['selectedImageId' => $image->id])
        ->assertViewHas('selected', fn ($selected) => $selected?->is($image))
        ->call('clear')
        ->assertSet('selectedImageId', null)
        ->assertViewHas('selected', null);
});
