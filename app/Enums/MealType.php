<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MealType: string implements HasLabel
{
    case Breakfast = 'breakfast';
    case Snack = 'snack';
    case Lunch = 'lunch';
    case PreWorkout = 'pre_workout';
    case Dinner = 'dinner';
    case Extra = 'extra';

    public function getLabel(): string
    {
        return match ($this) {
            self::Breakfast => 'Colazione',
            self::Snack => 'Merenda',
            self::Lunch => 'Pranzo',
            self::PreWorkout => 'Merenda pomeridiana',
            self::Dinner => 'Cena',
            self::Extra => 'Altro pasto',
        };
    }

    /**
     * Meals offered every day, in the order they are shown.
     *
     * @return list<self>
     */
    public static function daily(): array
    {
        return [self::Breakfast, self::Snack, self::Lunch, self::PreWorkout, self::Dinner];
    }
}
