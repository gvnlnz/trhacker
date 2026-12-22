<?php

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-22 10:00');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('the calendar counts training and rest days since the first workout', function () {
    Workout::factory()->for($this->user)->createMany([['date' => '2026-12-18'], ['date' => '2026-12-20'], ['date' => '2026-12-20']]);
    Workout::factory()->create(['date' => '2026-12-19']);

    Livewire::test(Dashboard::class)
        ->assertViewHas('trainedCount', 2)
        ->assertViewHas('restCount', 2)
        ->assertSee('2 giorni di allenamento, 2 di riposo');
});

test('selecting a day shows its workouts and copyable data', function () {
    Workout::factory()->for($this->user)->has(WorkoutExercise::factory(), 'exercises')->create(['date' => '2026-12-18']);

    Livewire::test(Dashboard::class)
        ->assertSee('Nessun allenamento registrato.')
        ->call('selectDate', '2026-12-18')
        ->assertSee('12 · 10 · 8')
        ->assertSee('# Diario del 18\\/12\\/2026', false);
});

test('an invalid date falls back to today', function (string $date) {
    Livewire::withQueryParams(['date' => $date])->test(Dashboard::class)->assertSet('date', '2026-12-22');
})->with(['2026-02-31', 'abc', '']);

test('the month changes also from the last day of a long month', function () {
    Livewire::withQueryParams(['date' => '2026-01-31'])->test(Dashboard::class)
        ->call('changeMonth', 1)
        ->assertSet('date', '2026-02-01');
});

test('body data are asked in the page without being sent to the server', function () {
    $this->get('/')->assertOk()
        ->assertSee('Vuoi inserire peso, età e altezza?')
        ->assertSee('localStorage', false)
        ->assertDontSee('ui-avatars.com', false);
});
