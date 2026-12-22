<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FoodCategory: string implements HasLabel
{
    case Vegetable = 'vegetable';
    case Fruit = 'fruit';
    case Carbohydrate = 'carbohydrate';
    case Protein = 'protein';
    case Fat = 'fat';
    case Legume = 'legume';
    case Dairy = 'dairy';
    case Sweet = 'sweet';
    case Drink = 'drink';
    case Supplement = 'supplement';

    public function getLabel(): string
    {
        return match ($this) {
            self::Vegetable => 'Verdura',
            self::Fruit => 'Frutta',
            self::Carbohydrate => 'Carboidrato',
            self::Protein => 'Proteina',
            self::Fat => 'Grasso',
            self::Legume => 'Legume',
            self::Dairy => 'Latticino',
            self::Sweet => 'Dolce',
            self::Drink => 'Bevanda',
            self::Supplement => 'Integratore',
        };
    }
}
