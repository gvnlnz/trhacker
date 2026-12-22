<?php

use App\Enums\MealType;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Nutrition;
use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->food = Food::factory()->for($this->user)->create(['name' => 'Avena']);
});

function nutritionPage(string $date = '2026-12-20')
{
    return Livewire::withQueryParams(['date' => $date])->test(Nutrition::class);
}

test('daily and extra meals are saved for the day and shown again', function () {
    nutritionPage()
        ->fillForm([
            'meals' => ['breakfast' => [$this->food->id]],
            'extraMeals' => [['name' => 'Spuntino notturno', 'foods' => [$this->food->id]]],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $meals = $this->user->meals()->with('foods')->orderBy('position')->get();

    expect($meals)->toHaveCount(2)
        ->and($meals[0])->type->toBe(MealType::Breakfast)
        ->and($meals[0]->date->toDateString())->toBe('2026-12-20')
        ->and($meals[0]->foods->modelKeys())->toBe([$this->food->id])
        ->and($meals[1])->type->toBe(MealType::Extra)->name->toBe('Spuntino notturno');

    nutritionPage()->assertFormSet(['meals.breakfast' => [$this->food->id]]);
});

test('saving again replaces only the meals of that user and day', function () {
    $otherDay = Meal::factory()->for($this->user)->hasAttached($this->food, relationship: 'foods')->create(['date' => '2026-12-19']);
    $otherUser = Meal::factory()->create(['date' => '2026-12-20']);
    $page = nutritionPage()->fillForm(['meals' => ['lunch' => [$this->food->id]]])->call('save');

    $page->fillForm(['meals' => ['lunch' => []]])->call('save')->assertHasNoFormErrors();

    expect(Meal::pluck('id')->all())->toBe([$otherDay->id, $otherUser->id]);
});

test('switching day saves the current one', function () {
    nutritionPage()
        ->fillForm(['meals' => ['dinner' => [$this->food->id]]])
        ->call('shiftDate', 1)
        ->assertSet('date', '2026-12-21')
        ->assertFormSet(['meals.dinner' => []]);

    expect($this->user->meals()->sole())->type->toBe(MealType::Dinner)
        ->date->toDateString()->toBe('2026-12-20');
});

test('a new food is created from a meal and suggested later', function () {
    nutritionPage()
        ->callAction(TestAction::make('createOption')->schemaComponent('meals.breakfast'), ['name' => 'Uova', 'categories' => ['protein', 'fat']])
        ->assertHasNoFormErrors()
        ->call('save');

    $food = $this->user->foods()->firstWhere('name', 'Uova');

    expect($food->categories->map->value->all())->toBe(['protein', 'fat'])
        ->and($this->user->meals()->sole()->foods->modelKeys())->toBe([$food->id])
        ->and(nutritionPage()->instance()->form->getComponent('meals.lunch')->getOptions())->toBe([$food->id => 'Uova', $this->food->id => 'Avena']);
});

test('foods of other users cannot be used', function () {
    $foreignFood = Food::factory()->create();

    nutritionPage()
        ->fillForm(['meals' => ['lunch' => [$foreignFood->id]]])
        ->call('save')
        ->assertHasFormErrors(['meals.lunch.0']);

    expect(Meal::count())->toBe(0);
});

test('saving meals returns to that day in the diary', function () {
    nutritionPage()
        ->assertSee('Merenda pomeridiana')
        ->call('save')
        ->assertRedirect(Dashboard::getUrl(['date' => '2026-12-20']));
});
