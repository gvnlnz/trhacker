<?php

namespace App\Services;

use App\Enums\ExportFormat;
use App\Http\Resources\MealResource;
use App\Http\Resources\WorkoutResource;
use App\Models\User;
use App\Models\Workout;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Single source of the exported data, shared by the API and the "copy" buttons.
 */
class DiaryExporter
{
    /**
     * @return array{workout: array<string, mixed>}
     */
    public function workout(Workout $workout): array
    {
        return ['workout' => WorkoutResource::make($workout->loadMissing('exercises'))->resolve()];
    }

    /**
     * @param  Collection<int, Workout>  $workouts
     * @return array{workouts: list<array<string, mixed>>}
     */
    public function workouts(Collection $workouts): array
    {
        return ['workouts' => array_values(WorkoutResource::collection($workouts->loadMissing('exercises'))->resolve())];
    }

    /**
     * @return array{date: string, workouts?: list<array<string, mixed>>, meals?: list<array<string, mixed>>}
     */
    public function day(User $user, string $date, bool $withWorkouts = true, bool $withMeals = true): array
    {
        $payload = ['date' => $date];

        if ($withWorkouts) {
            $payload += $this->workouts($user->workouts()->whereDate('date', $date)->oldest('id')->get());
        }

        if ($withMeals) {
            $meals = $user->meals()->with('foods')->whereDate('date', $date)->orderBy('position')->get();
            $payload['meals'] = array_values(MealResource::collection($meals)->resolve());
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function render(array $payload, ExportFormat $format): string
    {
        return match ($format) {
            ExportFormat::Json => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ExportFormat::Markdown => $this->toMarkdown($payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function toMarkdown(array $payload): string
    {
        $blocks = [];

        if (isset($payload['date'])) {
            $blocks[] = '# Diario del '.$this->formatDate($payload['date']);
        }

        if (isset($payload['workout'])) {
            $blocks[] = $this->workoutToMarkdown($payload['workout']);
        }

        if (isset($payload['workouts'])) {
            $blocks = [...$blocks, ...array_map($this->workoutToMarkdown(...), $payload['workouts'])];

            if ($payload['workouts'] === []) {
                $blocks[] = "## Allenamento\n\nNessun allenamento registrato.";
            }
        }

        if (isset($payload['meals'])) {
            $blocks[] = '## Pasti';
            $blocks = [...$blocks, ...array_map($this->mealToMarkdown(...), $payload['meals'])];

            if ($payload['meals'] === []) {
                $blocks[] = 'Nessun pasto registrato.';
            }
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * @param  array<string, mixed>  $workout
     */
    private function workoutToMarkdown(array $workout): string
    {
        $blocks = ["## Allenamento: {$workout['type_label']} ({$this->formatDate($workout['date'])})"];

        if (filled($workout['notes'])) {
            $blocks[] = "Note: {$workout['notes']}";
        }

        $exercises = array_map(
            fn (array $exercise): string => "- **{$exercise['name']}**: {$exercise['sets']} serie (ripetizioni: ".implode(', ', $exercise['reps']).')',
            $workout['exercises'],
        );
        $blocks[] = $exercises === [] ? 'Nessun esercizio registrato.' : implode("\n", $exercises);

        return implode("\n\n", $blocks);
    }

    /**
     * @param  array<string, mixed>  $meal
     */
    private function mealToMarkdown(array $meal): string
    {
        $foods = array_map(
            fn (array $food): string => "- {$food['name']}".($food['categories'] === [] ? '' : ' ('.implode(', ', $food['categories']).')'),
            $meal['foods'],
        );

        return "### {$meal['name']}\n\n".implode("\n", $foods);
    }

    private function formatDate(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }
}
