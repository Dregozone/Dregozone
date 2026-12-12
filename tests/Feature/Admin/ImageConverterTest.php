<?php

use App\Livewire\Admin\ImageConverter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\WithFileUploads;

uses(RefreshDatabase::class);

test('guests are redirected from the image converter', function () {
    $this->get('/admin/image-converter')->assertRedirect('/login');
});

test('non-admin users are forbidden from the image converter', function () {
    $this->actingAs(User::factory()->create(['email' => 'user@example.com']));

    $this->get('/admin/image-converter')->assertForbidden();
});

test('admin sees the image converter with an image-only file input', function () {
    $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));

    $this->get('/admin/image-converter')
        ->assertSuccessful()
        ->assertSee('Image Converter')
        ->assertSee('id="image-upload"', false)
        ->assertSee('accept="image/*"', false);
});

test('the image converter never sends the file to the server', function () {
    // The conversion runs in the browser (FileReader), so the component has no upload
    // property or action for a file to reach: nothing is stored server-side.
    $this->actingAs(User::factory()->create(['email' => 'aclearmonth@gmail.com']));

    $component = Livewire::test(ImageConverter::class)->assertSuccessful();

    expect(array_keys($component->instance()->all()))->toBe([])
        ->and(class_uses_recursive(ImageConverter::class))->not->toContain(WithFileUploads::class);

    $this->get('/admin/image-converter')
        ->assertDontSee('wire:model', false)
        ->assertSee('readAsDataURL', false);
});
