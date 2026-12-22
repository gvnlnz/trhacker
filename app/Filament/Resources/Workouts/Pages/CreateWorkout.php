<?php

namespace App\Filament\Resources\Workouts\Pages;

use App\Actions\SaveWorkout;
use App\Filament\Resources\Workouts\WorkoutResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateWorkout extends CreateRecord
{
    protected static string $resource = WorkoutResource::class;

    protected static ?string $title = 'Nuovo allenamento';

    protected static bool $canCreateAnother = false;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SaveWorkout::class)->handle(auth()->user(), [
            'date' => $data['date'],
            'type' => $data['type'],
            'notes' => $data['notes'] ?? null,
            'exercises' => $data['exercises'] ?? [],
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return WorkoutResource::getUrl('index');
    }
}
