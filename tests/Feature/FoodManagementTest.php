<?php

use App\Filament\Resources\Foods\Pages\ManageFoods;
use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('users only see their own foods', function () {
    $own = Food::factory()->for($this->user)->create();
    $other = Food::factory()->create();

    Livewire::test(ManageFoods::class)->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$other]);
});

test('food names are unique for each user', function () {
    Food::factory()->create(['name' => 'Riso']);

    Livewire::test(ManageFoods::class)
        ->callAction('create', ['name' => 'Riso', 'categories' => ['carbohydrate']])
        ->assertHasNoFormErrors()
        ->callAction('create', ['name' => 'Riso', 'categories' => ['carbohydrate']])
        ->assertHasFormErrors(['name']);

    expect($this->user->foods()->count())->toBe(1);
});

test('a food used in a meal cannot be deleted', function () {
    $used = Food::factory()->for($this->user)->create();
    $unused = Food::factory()->for($this->user)->create();
    Meal::factory()->for($this->user)->hasAttached($used, relationship: 'foods')->create();

    Livewire::test(ManageFoods::class)
        ->assertActionHidden(TestAction::make('delete')->table($used))
        ->callAction(TestAction::make('delete')->table($unused));

    expect($this->user->foods()->pluck('id')->all())->toBe([$used->id]);
});
