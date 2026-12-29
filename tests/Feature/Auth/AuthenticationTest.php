<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login');

    $response
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login');

    $response->assertHasErrors('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $response->assertRedirect('/');

    $this->assertGuest();
});

test('failed logins are throttled by account, not by the spelling of the email', function () {
    $user = User::factory()->create(['email' => 'first@example.com']);

    foreach (range(1, 5) as $attempt) {
        Livewire::test(Login::class)
            ->set('email', 'first@example.com')
            ->set('password', 'wrong-password')
            ->call('login')
            ->assertHasErrors(['email' => __('auth.failed')]);
    }

    // SQLite has no accent-insensitive collation, so a new address stands in for a second
    // spelling that the production database would match to the same account.
    $user->update(['email' => 'second@example.com']);

    Livewire::test(Login::class)
        ->set('email', 'second@example.com')
        ->set('password', 'password')
        ->call('login')
        ->assertHasErrors('email');

    $this->assertGuest();
});
