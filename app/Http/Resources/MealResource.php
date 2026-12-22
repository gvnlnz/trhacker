<?php

namespace App\Http\Resources;

use App\Enums\FoodCategory;
use App\Models\Food;
use App\Models\Meal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Meal
 */
class MealResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => $this->type->value,
            'name' => $this->label(),
            'foods' => $this->foods->map(fn (Food $food): array => [
                'name' => $food->name,
                'categories' => $food->categories->map(fn (FoodCategory $category): string => $category->getLabel())->all(),
            ])->all(),
        ];
    }
}
