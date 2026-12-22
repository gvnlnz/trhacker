<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum WorkoutType: string implements HasLabel
{
    case Push = 'push';
    case Pull = 'pull';
    case ChestShouldersTriceps = 'chest_shoulders_triceps';
    case BicepsBackLegs = 'biceps_back_legs';
    case Custom = 'custom';

    public function getLabel(): string
    {
        return match ($this) {
            self::Push => 'Spinta',
            self::Pull => 'Tirata',
            self::ChestShouldersTriceps => 'Petto-spalle-tricipiti',
            self::BicepsBackLegs => 'Bicipiti-schiena-gambe',
            self::Custom => 'Libero',
        };
    }

    /**
     * Exercises suggested when starting a workout of this type.
     *
     * @return list<string>
     */
    public function suggestedExercises(): array
    {
        return match ($this) {
            self::Push => ['Push-up', 'Dips', 'Dips agli anelli', 'Pike push-up', 'Push-up a diamante'],
            self::Pull => ['Pull-up', 'Chin-up', 'Australian pull-up', 'Rematore agli anelli', 'Curl agli anelli'],
            self::ChestShouldersTriceps => ['Panca piana', 'Push-up', 'Military press', 'Alzate laterali', 'Dips', 'French press'],
            self::BicepsBackLegs => ['Pull-up', 'Rematore', 'Curl con manubri', 'Squat', 'Affondi', 'Calf raise'],
            self::Custom => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function allSuggestedExercises(): array
    {
        return array_values(collect(self::cases())
            ->flatMap(fn (self $type): array => $type->suggestedExercises())
            ->unique()
            ->all());
    }
}
