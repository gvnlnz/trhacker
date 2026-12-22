<?php

namespace App\Filament\Resources\Workouts\Pages;

use App\Filament\Resources\Workouts\WorkoutResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListWorkouts extends ListRecords
{
    protected static string $resource = WorkoutResource::class;

    protected static ?string $title = 'Storico allenamenti';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuovo allenamento')->icon(Heroicon::Plus),
        ];
    }
}
