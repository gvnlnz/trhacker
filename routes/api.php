<?php

use App\Http\Controllers\Api\V1\DayController;
use App\Http\Controllers\Api\V1\WorkoutController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
    Route::get('workouts', [WorkoutController::class, 'index'])->name('workouts.index');
    Route::get('workouts/{workout}', [WorkoutController::class, 'show'])->whereNumber('workout')->name('workouts.show');

    Route::get('days/{date}', [DayController::class, 'show'])->name('days.show');
    Route::get('days/{date}/workouts', [DayController::class, 'workouts'])->name('days.workouts');
    Route::get('days/{date}/meals', [DayController::class, 'meals'])->name('days.meals');
});
