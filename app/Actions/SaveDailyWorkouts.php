<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveDailyWorkouts
{
    public function __construct(private SaveWorkout $saveWorkout) {}

    /**
     * Save the workouts shown for a day, updating the existing ones in place.
     *
     * Only workouts that were loaded in the page and then removed are deleted, so one
     * added meanwhile from elsewhere is never lost.
     *
     * @param  array<array{id?: int|string|null, type?: mixed, notes?: ?string, exercises?: array<mixed>}>  $workouts
     * @param  list<int>  $loadedIds  Workouts of the day when the page was filled.
     * @param  bool  $keepEmpty  Whether new workouts without sets and notes are saved.
     */
    public function handle(User $user, string $date, array $workouts, array $loadedIds, bool $keepEmpty): void
    {
        DB::transaction(function () use ($user, $date, $workouts, $loadedIds, $keepEmpty): void {
            $existing = $user->workouts()->whereDate('date', $date)->whereKey($loadedIds)->get()->keyBy('id');

            foreach ($workouts as $data) {
                $workout = filled($data['id'] ?? null) ? $existing->pull($data['id']) : null;

                if (blank($data['type'] ?? null) || (! $workout && ! $keepEmpty && $this->isEmpty($data))) {
                    continue;
                }

                $this->saveWorkout->handle($user, [...$data, 'date' => $date], $workout);
            }

            $existing->each->delete();
        });
    }

    /**
     * @param  array{notes?: ?string, exercises?: array<mixed>}  $data
     */
    private function isEmpty(array $data): bool
    {
        return blank($data['notes'] ?? null)
            && collect($data['exercises'] ?? [])->pluck('reps')->flatten()->filter(filled(...))->isEmpty();
    }
}
