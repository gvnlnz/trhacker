<?php

namespace App\Filament\Resources\Foods\Pages;

use App\Filament\Resources\Foods\FoodResource;
use App\Models\Food;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageFoods extends ManageRecords
{
    protected static string $resource = FoodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Nuovo cibo')
                ->using(fn (array $data): Food => auth()->user()->foods()->create($data)),
        ];
    }
}
