<?php

use App\Filament\Auth\Login;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('a user logs in with username and password', function () {
    $user = User::factory()->create(['username' => 'gavio', 'email' => null]);

    Livewire::test(Login::class)
        ->fillForm(['username' => 'gavio', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
});

test('a wrong password is rejected on the username field', function () {
    User::factory()->create(['username' => 'gavio']);

    Livewire::test(Login::class)
        ->fillForm(['username' => 'gavio', 'password' => 'sbagliata'])
        ->call('authenticate')
        ->assertHasFormErrors(['username']);

    $this->assertGuest();
});

test('guests are sent to the login page', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/', '/allenamenti', '/allenamenti/nuovo', '/allenamento', '/pasti', '/cibi', '/api-token']);

test('registration and password reset do not exist', function () {
    $this->get('/register')->assertNotFound();

    expect(Route::has('filament.app.auth.register'))->toBeFalse()
        ->and(Route::has('filament.app.auth.password-reset.request'))->toBeFalse();
});
