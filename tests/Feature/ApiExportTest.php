<?php

use App\Enums\FoodCategory;
use App\Models\Food;
use App\Models\Meal;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->workout = Workout::factory()->for($this->user)
        ->has(WorkoutExercise::factory(), 'exercises')
        ->create(['date' => '2026-12-20', 'notes' => 'Bene']);
    $food = Food::factory()->for($this->user)->create(['name' => 'Uova', 'categories' => [FoodCategory::Protein, FoodCategory::Fat]]);
    Meal::factory()->for($this->user)->hasAttached($food, relationship: 'foods')->create(['date' => '2026-12-20']);
    $this->token = $this->user->createToken('test', ['read'])->plainTextToken;
});

test('requests without a valid token are refused', function (string $path) {
    $this->get($path)->assertUnauthorized();
    $this->withToken('1|falso')->get($path)->assertUnauthorized();
})->with(['/api/v1/workouts', '/api/v1/workouts/1', '/api/v1/days/2026-12-20', '/api/v1/days/2026-12-20/workouts', '/api/v1/days/2026-12-20/meals']);

test('a day is exported as json', function () {
    $this->withToken($this->token)->get('/api/v1/days/2026-12-20')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJson([
            'date' => '2026-12-20',
            'workouts' => [[
                'id' => $this->workout->id,
                'date' => '2026-12-20',
                'type' => 'push',
                'type_label' => 'Spinta',
                'notes' => 'Bene',
                'exercises' => [['name' => 'Push-up', 'sets' => 3, 'reps' => [12, 10, 8]]],
            ]],
            'meals' => [[
                'type' => 'lunch',
                'name' => 'Pranzo',
                'foods' => [['name' => 'Uova', 'categories' => ['Proteina', 'Grasso']]],
            ]],
        ]);
});

test('a day is exported as markdown', function () {
    $response = $this->withToken($this->token)->get('/api/v1/days/2026-12-20?format=markdown')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');

    expect($response->getContent())->toBe(<<<'MD'
        # Diario del 20/12/2026

        ## Allenamento: Spinta (20/12/2026)

        Note: Bene

        - **Push-up**: 3 serie (ripetizioni: 12, 10, 8)

        ## Pasti

        ### Pranzo

        - Uova (Proteina, Grasso)

        MD);
});

test('workouts and meals of a day are exported separately', function () {
    $this->withToken($this->token)->get('/api/v1/days/2026-12-20/workouts')->assertJsonCount(1, 'workouts')->assertJsonMissingPath('meals');
    $this->withToken($this->token)->get('/api/v1/days/2026-12-20/meals')->assertJsonCount(1, 'meals')->assertJsonMissingPath('workouts');
});

test('a single workout is exported', function () {
    $this->withToken($this->token)->get("/api/v1/workouts/{$this->workout->id}")
        ->assertOk()
        ->assertJsonPath('workout.id', $this->workout->id);
});

test('workouts are filtered by inclusive dates', function () {
    Workout::factory()->for($this->user)->createMany([['date' => '2026-12-19'], ['date' => '2026-12-21']]);

    $this->withToken($this->token)->get('/api/v1/workouts?from=2026-12-20&to=2026-12-21')
        ->assertOk()
        ->assertJsonPath('workouts.*.date', ['2026-12-21', '2026-12-20']);
});

test('invalid input gets a validation error', function (string $path) {
    $this->withToken($this->token)->get($path)->assertUnprocessable();
})->with([
    '/api/v1/workouts?format=xml',
    '/api/v1/workouts?from=ieri',
    '/api/v1/workouts?from=2026-12-21&to=2026-12-20',
    '/api/v1/days/2026-02-31',
    '/api/v1/days/oggi',
]);

test('data of other users are never exposed', function () {
    $token = User::factory()->create()->createToken('altro', ['read'])->plainTextToken;

    $this->withToken($token)->get("/api/v1/workouts/{$this->workout->id}")->assertNotFound();
    $this->withToken($token)->get('/api/v1/workouts')->assertExactJson(['workouts' => []]);
    $this->withToken($token)->get('/api/v1/days/2026-12-20')->assertExactJson(['date' => '2026-12-20', 'workouts' => [], 'meals' => []]);
});
