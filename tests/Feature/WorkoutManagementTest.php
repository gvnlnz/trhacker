<?php

use App\Enums\WorkoutType;
use App\Filament\Resources\Workouts\Pages\CreateWorkout;
use App\Filament\Resources\Workouts\Pages\EditWorkout;
use App\Filament\Resources\Workouts\Pages\ListWorkouts;
use App\Filament\Resources\Workouts\WorkoutResource;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

/** Names of the exercises currently shown in the form. */
function formExerciseNames(array $exercises): array
{
    return array_values(array_column($exercises, 'name'));
}

test('choosing a day type suggests its exercises', function (WorkoutType $type) {
    $page = Livewire::test(CreateWorkout::class)->set('data.type', $type->value);

    expect(formExerciseNames($page->get('data.exercises')))->toBe($type->suggestedExercises());
})->with(WorkoutType::cases());

test('changing the day type keeps exercises that already have repetitions', function () {
    $page = Livewire::test(CreateWorkout::class)->set('data.type', 'push');
    $exerciseKey = array_key_first($page->get('data.exercises'));
    $setKey = array_key_first($page->get("data.exercises.{$exerciseKey}.reps"));

    $page->set("data.exercises.{$exerciseKey}.reps.{$setKey}.value", 15)->set('data.type', 'pull');

    expect(formExerciseNames($page->get('data.exercises')))->toBe(['Push-up', ...WorkoutType::Pull->suggestedExercises()]);

    $page->call('create')->assertHasNoFormErrors();

    expect(WorkoutExercise::sole())->name->toBe('Push-up')->reps->toBe([15]);
});

test('a workout is saved with sets in order, without empty sets and exercises', function () {
    Livewire::test(CreateWorkout::class)
        ->set('data.type', 'push')
        ->fillForm([
            'date' => '2026-12-20',
            'notes' => 'Buone sensazioni',
            'exercises' => [
                formExercise(' Dips  agli anelli ', [10, null, 8]),
                formExercise('Push-up', [null, null]),
                formExercise('Pike push-up', [6]),
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $workout = $this->user->workouts()->sole();

    expect($workout)
        ->type->toBe(WorkoutType::Push)
        ->notes->toBe('Buone sensazioni')
        ->and($workout->date->toDateString())->toBe('2026-12-20')
        ->and($workout->exercises->map->only(['name', 'reps'])->all())->toBe([
            ['name' => 'Dips agli anelli', 'reps' => [10, 8]],
            ['name' => 'Pike push-up', 'reps' => [6]],
        ]);
});

test('invalid workouts are rejected', function (array $data, string $field) {
    Livewire::test(CreateWorkout::class)
        ->fillForm(['type' => 'push', 'date' => '2026-12-20', ...$data])
        ->call('create')
        ->assertHasFormErrors([$field]);

    expect(Workout::count())->toBe(0);
})->with([
    'missing type' => [['type' => null], 'type'],
    'missing date' => [['date' => null], 'date'],
]);

test('zero or negative repetitions are rejected', function (int $reps) {
    Livewire::test(CreateWorkout::class)
        ->fillForm(['type' => 'push', 'exercises' => [formExercise('Dips', [$reps])]])
        ->call('create')
        ->assertHasErrors();

    expect(Workout::count())->toBe(0);
})->with([0, -5]);

test('a workout is edited replacing its exercises', function () {
    $workout = Workout::factory()->for($this->user)->has(WorkoutExercise::factory(), 'exercises')->create();

    Livewire::test(EditWorkout::class, ['record' => $workout->id])
        ->assertSee('Copia dati allenamento')
        ->fillForm(['exercises' => [formExercise('Dips', [5, 5])]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($workout->exercises()->sole())->name->toBe('Dips')->reps->toBe([5, 5]);
});

test('saving an untouched workout keeps its exercises', function () {
    $workout = Workout::factory()->for($this->user)->has(WorkoutExercise::factory(), 'exercises')->create();

    Livewire::test(EditWorkout::class, ['record' => $workout->id])->call('save')->assertHasNoFormErrors();

    expect($workout->exercises()->sole())->name->toBe('Push-up')->reps->toBe([12, 10, 8]);
});

test('users only reach their own workouts', function () {
    $own = Workout::factory()->for($this->user)->create();
    $other = Workout::factory()->create();

    Livewire::test(ListWorkouts::class)->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$other]);
    $this->get("/allenamenti/{$other->id}")->assertNotFound();
    $this->get("/allenamenti/{$own->id}")->assertOk();
});

test('the list shows the latest workout first and can be sorted by date', function () {
    $older = Workout::factory()->for($this->user)->create(['date' => '2026-12-01']);
    $newer = Workout::factory()->for($this->user)->create(['date' => '2026-12-10']);

    Livewire::test(ListWorkouts::class)
        ->assertCanSeeTableRecords([$newer, $older], inOrder: true)
        ->sortTable('date')
        ->assertCanSeeTableRecords([$older, $newer], inOrder: true);
});

test('saving or deleting a workout returns to the list', function () {
    $listUrl = WorkoutResource::getUrl('index');
    Livewire::test(CreateWorkout::class)->fillForm(['type' => 'push'])->call('create')->assertRedirect($listUrl);
    $editPage = fn () => Livewire::test(EditWorkout::class, ['record' => $this->user->workouts()->sole()->id]);

    $editPage()->call('save')->assertRedirect($listUrl);
    $editPage()->callAction('delete')->assertRedirect($listUrl);

    expect($this->user->workouts()->count())->toBe(0);
});
