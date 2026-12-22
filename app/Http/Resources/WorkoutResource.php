<?php

namespace App\Http\Resources;

use App\Models\Workout;
use App\Models\WorkoutExercise;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Workout
 */
class WorkoutResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'type' => $this->type->value,
            'type_label' => $this->type->getLabel(),
            'notes' => $this->notes,
            'exercises' => $this->exercises->map(fn (WorkoutExercise $exercise): array => [
                'name' => $exercise->name,
                'sets' => count($exercise->reps),
                'reps' => $exercise->reps,
            ])->all(),
        ];
    }
}
