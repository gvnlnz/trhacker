<?php

namespace App\Actions;

use App\Enums\MealType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveDailyMeals
{
    /**
     * Replace everything the user ate on the given day. Meals without foods are not saved.
     *
     * @param  array<string, array<int|string>|null>  $meals  Food ids keyed by meal type.
     * @param  array<array{name: string, foods?: array<int|string>|null}>  $extraMeals
     */
    public function handle(User $user, string $date, array $meals, array $extraMeals = []): void
    {
        $rows = collect(MealType::daily())
            ->map(fn (MealType $type): array => ['type' => $type, 'name' => null, 'foods' => $meals[$type->value] ?? []])
            ->concat(collect($extraMeals)->map(fn (array $meal): array => [
                'type' => MealType::Extra,
                'name' => Str::squish($meal['name']),
                'foods' => $meal['foods'] ?? [],
            ]));

        $ownedFoodIds = $user->foods()->whereKey($rows->pluck('foods')->flatten()->unique())->pluck('id');

        DB::transaction(function () use ($user, $date, $rows, $ownedFoodIds): void {
            $user->meals()->whereDate('date', $date)->delete();

            foreach ($rows->values() as $position => $row) {
                $foodIds = $ownedFoodIds->intersect($row['foods']);

                if ($foodIds->isEmpty()) {
                    continue;
                }

                $user->meals()
                    ->create(['date' => $date, 'type' => $row['type'], 'name' => $row['name'], 'position' => $position])
                    ->foods()
                    ->attach($foodIds);
            }
        });
    }
}
