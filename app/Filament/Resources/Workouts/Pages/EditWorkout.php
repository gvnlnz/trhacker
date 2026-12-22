<?php

namespace App\Filament\Resources\Workouts\Pages;

use App\Actions\SaveWorkout;
use App\Filament\Actions\CopyExportAction;
use App\Filament\Resources\Workouts\WorkoutResource;
use App\Models\Workout;
use App\Services\DiaryExporter;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Workout $record
 */
class EditWorkout extends EditRecord
{
    protected static string $resource = WorkoutResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CopyExportAction::make('Copia dati allenamento', fn (): array => app(DiaryExporter::class)->workout($this->record))
                ->button(),
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return WorkoutResource::getUrl('index');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['exercises'] = WorkoutResource::exercisesFormState($this->record);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(SaveWorkout::class)->handle(auth()->user(), [
            'date' => $data['date'],
            'type' => $data['type'],
            'notes' => $data['notes'] ?? null,
            'exercises' => $data['exercises'] ?? [],
        ], $this->record);
    }
}
