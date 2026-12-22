<?php

use App\Enums\WorkoutType;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Training;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function trainingPage(string $date = '2026-12-20')
{
    return Livewire::withQueryParams(['date' => $date])->test(Training::class);
}

/** State path of the nth workout shown in the page. */
function workoutPath($page, int $index = 0): string
{
    return 'data.workouts.'.array_keys($page->get('data.workouts'))[$index];
}

function workoutFor(User $user, string $date = '2026-12-20'): Workout
{
    return Workout::factory()->for($user)->has(WorkoutExercise::factory(), 'exercises')->create(['date' => $date]);
}

test('an empty day is ready to be filled without creating a workout first', function () {
    $page = trainingPage();
    $path = workoutPath($page);
    $page->set("{$path}.type", 'push');

    expect(array_values(array_column($page->get("{$path}.exercises"), 'name')))->toBe(WorkoutType::Push->suggestedExercises());

    $page->set("{$path}.exercises", [formExercise('Dips', [10, null, 8])])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(Dashboard::getUrl(['date' => '2026-12-20']));

    $workout = $this->user->workouts()->sole();

    expect($workout->date->toDateString())->toBe('2026-12-20')
        ->and($workout->exercises->sole())->name->toBe('Dips')->reps->toBe([10, 8]);
});

test('an existing workout is updated in place', function () {
    $workout = workoutFor($this->user);
    $page = trainingPage();

    $page->set(workoutPath($page).'.notes', 'Bene')->call('save')->assertHasNoErrors();

    expect($this->user->workouts()->sole())->id->toBe($workout->id)->notes->toBe('Bene')
        ->and($workout->exercises()->sole()->reps)->toBe([12, 10, 8]);
});

test('switching day saves the current one', function () {
    $page = trainingPage();
    $path = workoutPath($page);

    $page->set("{$path}.type", 'pull')
        ->set("{$path}.exercises", [formExercise('Pull-up', [5])])
        ->call('shiftDate', 1)
        ->assertHasNoErrors()
        ->assertSet('date', '2026-12-21');

    expect($this->user->workouts()->sole()->date->toDateString())->toBe('2026-12-20')
        ->and($page->get(workoutPath($page).'.type'))->toBeNull();
});

test('browsing days never records an untouched or barely started workout', function () {
    $page = trainingPage()->call('shiftDate', 1);

    $page->set(workoutPath($page).'.type', 'push')->call('shiftDate', 1)->assertHasNoErrors();

    expect(Workout::count())->toBe(0);
});

test('exercises without a day type are not silently lost', function () {
    $page = trainingPage();
    $path = workoutPath($page);

    $page->set("{$path}.exercises", [formExercise('Dips', [10])])
        ->call('shiftDate', 1)
        ->assertHasErrors(["{$path}.type"])
        ->assertSet('date', '2026-12-20');
});

test('removing a workout deletes only that one', function () {
    $removed = workoutFor($this->user);
    $kept = workoutFor($this->user);
    $otherDay = workoutFor($this->user, '2026-12-19');
    $page = trainingPage();
    $addedElsewhere = workoutFor($this->user);

    $page->set('data.workouts', array_slice($page->get('data.workouts'), 1, preserve_keys: true))
        ->call('save')
        ->assertHasNoErrors();

    $this->assertModelMissing($removed);
    expect($this->user->workouts()->oldest('id')->pluck('id')->all())->toBe([$kept->id, $otherDay->id, $addedElsewhere->id]);
});

test('workouts of other users are neither shown nor changed', function () {
    $foreign = workoutFor(User::factory()->create());
    $page = trainingPage();
    $path = workoutPath($page);

    expect($page->get("{$path}.id"))->toBeNull();

    $page->set("{$path}.id", $foreign->id)->set("{$path}.type", 'pull')->call('save');

    expect($foreign->fresh())->type->toBe(WorkoutType::Push)->user_id->toBe($foreign->user_id)
        ->and($foreign->exercises()->count())->toBe(1);
});
