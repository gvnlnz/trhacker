<?php

use App\Filament\Pages\ApiTokens;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('a created token is shown once and opens the api', function () {
    $page = Livewire::test(ApiTokens::class)->callAction('createToken', ['name' => 'script'])->assertHasNoFormErrors();
    $token = $page->get('plainTextToken');

    $page->assertSee($token);
    Livewire::test(ApiTokens::class)->assertDontSee($token);
    auth()->logout();
    $this->withToken($token)->get('/api/v1/workouts')->assertOk();
});

test('users revoke only their own tokens', function () {
    $own = $this->user->createToken('mio')->accessToken;
    $other = User::factory()->create()->createToken('altrui')->accessToken;

    Livewire::test(ApiTokens::class)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$other])
        ->callAction(TestAction::make('delete')->table($own));

    $this->assertModelMissing($own);
    $this->assertModelExists($other);
});
