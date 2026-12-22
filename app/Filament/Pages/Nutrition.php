<?php

namespace App\Filament\Pages;

use App\Actions\SaveDailyMeals;
use App\Enums\MealType;
use App\Filament\Actions\CopyExportAction;
use App\Filament\Pages\Concerns\EditsSelectedDay;
use App\Filament\Resources\Foods\FoodResource;
use App\Models\Food;
use App\Models\Meal;
use App\Services\DiaryExporter;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class Nutrition extends Page
{
    use EditsSelectedDay;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static ?string $navigationLabel = 'Pasti';

    protected static ?string $title = 'Pasti';

    protected static ?string $slug = 'pasti';

    protected static ?int $navigationSort = 3;

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Pasti della giornata')->columns(['lg' => 2])->schema(
                collect(MealType::daily())
                    ->map(fn (MealType $type): Select => $this->foodSelect("meals.{$type->value}")->label($type->getLabel()))
                    ->all(),
            ),
            Section::make('Altri pasti')->schema([
                Repeater::make('extraMeals')
                    ->hiddenLabel()
                    ->defaultItems(0)
                    ->reorderable(false)
                    ->addActionLabel('Aggiungi pasto')
                    ->columns(['lg' => 2])
                    ->schema([
                        TextInput::make('name')->label('Nome del pasto')->trim()->required()->maxLength(100),
                        $this->foodSelect('foods')->label('Cibi')->required(),
                    ]),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CopyExportAction::make('Copia dati pasti', fn (): array => app(DiaryExporter::class)->day(auth()->user(), $this->selectedDate()->toDateString(), withWorkouts: false))
                ->button(),
            $this->saveAction(),
        ];
    }

    protected function persist(bool $isExplicit): void
    {
        $state = $this->form->getState();

        app(SaveDailyMeals::class)->handle(
            auth()->user(),
            $this->selectedDate()->toDateString(),
            $state['meals'] ?? [],
            $state['extraMeals'] ?? [],
        );
    }

    protected function savedMessage(): string
    {
        return 'Pasti salvati';
    }

    protected function fillForm(): void
    {
        $meals = auth()->user()->meals()->with('foods')
            ->whereDate('date', $this->selectedDate())
            ->orderBy('position')
            ->get();
        [$extraMeals, $dailyMeals] = $meals->partition(fn (Meal $meal): bool => $meal->type === MealType::Extra);

        $this->form->fill([
            'meals' => collect(MealType::daily())->mapWithKeys(fn (MealType $type): array => [
                $type->value => $dailyMeals->firstWhere('type', $type)?->foods->modelKeys() ?? [],
            ])->all(),
            'extraMeals' => $extraMeals->map(fn (Meal $meal): array => [
                'name' => $meal->name,
                'foods' => $meal->foods->modelKeys(),
            ])->values()->all(),
        ]);
    }

    private function foodSelect(string $name): Select
    {
        return Select::make($name)
            ->multiple()
            ->searchable()
            ->placeholder('Cerca o aggiungi un cibo')
            ->options(fn (): array => $this->foodOptions())
            ->createOptionForm(FoodResource::formFields())
            ->createOptionModalHeading('Nuovo cibo')
            ->createOptionUsing(fn (array $data): int => auth()->user()->foods()->create($data)->getKey());
    }

    /**
     * The user's foods, the most eaten first.
     *
     * @return array<int, string>
     */
    private function foodOptions(): array
    {
        return auth()->user()->foods()
            ->withCount('meals')
            ->orderByDesc('meals_count')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Food $food): array => [$food->id => $food->name])
            ->all();
    }
}
