<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a user is created with a hashed password and no email', function () {
    $this->artisan('user:create', ['username' => 'gavio'])
        ->expectsQuestion('Password', 'segretissima')
        ->assertSuccessful();

    $user = User::sole();

    expect($user)->username->toBe('gavio')->email->toBeNull()
        ->and(Hash::check('segretissima', $user->password))->toBeTrue();
});

test('duplicate usernames and short passwords are refused', function (string $username, string $password) {
    User::factory()->create(['username' => 'gavio']);

    $this->artisan('user:create', ['username' => $username])
        ->expectsQuestion('Password', $password)
        ->assertFailed();

    expect(User::count())->toBe(1);
})->with([['gavio', 'segretissima'], ['altro', 'corta']]);
