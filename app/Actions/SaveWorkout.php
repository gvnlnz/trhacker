<?php

namespace App\Actions;

use App\Enums\WorkoutType;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveWorkout
{
    /**
     * Create or update a workout, replacing its exercises. Empty sets are
     * ignored and suggested exercises left without any set are not saved.
     *
     * @param  array{date: string, type: WorkoutType|string, notes?: ?string, exercises?: array<array{name: string, reps?: array<int|string|null>}>}  $data
     */
    public function handle(User $user, array $data, ?Workout $workout = null): Workout
    {
        $exercises = collect($data['exercises'] ?? [])
            ->map(fn (array $exercise): array => [
                'name' => Str::squish($exercise['name']),
                'reps' => collect($exercise['reps'] ?? [])
                    ->filter(fn (int|string|null $reps): bool => filled($reps))
                    ->map(fn (int|string $reps): int => (int) $reps)
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $exercise): bool => $exercise['reps'] !== [])
            ->values()
            ->map(fn (array $exercise, int $position): array => [...$exercise, 'position' => $position]);

        return DB::transaction(function () use ($user, $data, $workout, $exercises): Workout {
            $workout ??= $user->workouts()->make();
            $workout->fill([
                'date' => $data['date'],
                'type' => $data['type'],
                'notes' => $data['notes'] ?? null,
            ])->save();

            $workout->exercises()->delete();
            $workout->exercises()->createMany($exercises);

            return $workout->load('exercises');
        });
    }
}
