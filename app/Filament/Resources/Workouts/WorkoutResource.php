<?php

namespace App\Filament\Resources\Workouts;

use App\Enums\WorkoutType;
use App\Filament\Actions\CopyExportAction;
use App\Models\Workout;
use App\Models\WorkoutExercise;
use App\Services\DiaryExporter;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class WorkoutResource extends Resource
{
    public const string EXERCISES_HELP = 'Scrivi le ripetizioni di ogni serie. Le serie vuote e gli esercizi senza serie non vengono salvati.';

    private const DEFAULT_SETS = 3;

    protected static ?string $model = Workout::class;

    protected static ?string $slug = 'allenamenti';

    protected static ?string $modelLabel = 'allenamento';

    protected static ?string $pluralModelLabel = 'allenamenti';

    protected static ?string $navigationLabel = 'Storico allenamenti';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereBelongsTo(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Giornata')->schema([
                self::typeField()->required(),
                DatePicker::make('date')
                    ->label('Data')
                    ->default(fn (): string => today()->toDateString())
                    ->required(),
            ]),
            Section::make('Esercizi')->description(self::EXERCISES_HELP)->schema([
                self::exercisesField()->hiddenLabel(),
            ]),
            Section::make()->schema([
                self::notesField(),
            ]),
        ]);
    }

    /**
     * The fields below are shared with the daily workouts page.
     */
    public static function typeField(): ToggleButtons
    {
        return ToggleButtons::make('type')
            ->label('Che giornata è?')
            ->options(WorkoutType::class)
            ->inline()
            ->live()
            ->afterStateUpdated(function (WorkoutType|string|null $state, Get $get, Set $set): void {
                $type = $state instanceof WorkoutType ? $state : WorkoutType::tryFrom((string) $state);
                $set('exercises', self::mergeSuggestedExercises($get('exercises') ?? [], $type));
            });
    }

    public static function exercisesField(): Repeater
    {
        return Repeater::make('exercises')
            ->label('Esercizi')
            ->defaultItems(0)
            ->reorderableWithButtons()
            ->addActionLabel('Aggiungi esercizio')
            ->schema([
                TextInput::make('name')
                    ->label('Esercizio')
                    ->datalist(fn (): array => self::exerciseSuggestions())
                    ->autocomplete(false)
                    ->trim()
                    ->required()
                    ->maxLength(100),
                Repeater::make('reps')
                    ->label('Ripetizioni per serie')
                    ->simple(
                        TextInput::make('value')
                            ->label('Ripetizioni')
                            ->placeholder('Rip.')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(10000),
                    )
                    ->defaultItems(self::DEFAULT_SETS)
                    ->reorderable(false)
                    ->grid(['default' => 2, 'sm' => 4])
                    ->addActionLabel('Aggiungi serie'),
            ]);
    }

    public static function notesField(): Textarea
    {
        return Textarea::make('notes')->label('Note')->rows(3)->maxLength(5000);
    }

    /**
     * @return list<array{name: string, reps: list<int>}>
     */
    public static function exercisesFormState(Workout $workout): array
    {
        return array_values($workout->exercises
            ->map(fn (WorkoutExercise $exercise): array => $exercise->only(['name', 'reps']))
            ->all());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('exercises'))
            ->defaultSort(fn (Builder $query): Builder => $query->latest('date')->latest('id'))
            ->columns([
                TextColumn::make('date')->label('Data')->date('d/m/Y')->sortable(),
                TextColumn::make('type')->label('Giornata')->badge(),
                TextColumn::make('exercises.name')->label('Esercizi')->listWithLineBreaks()->limitList(4),
                TextColumn::make('sets')
                    ->label('Serie')
                    ->state(fn (Workout $record): int => $record->exercises->sum(fn (WorkoutExercise $exercise): int => count($exercise->reps))),
            ])
            ->filters([
                SelectFilter::make('type')->label('Giornata')->options(WorkoutType::class),
            ])
            ->recordActions([
                CopyExportAction::make('Copia dati allenamento', fn (Workout $record): array => app(DiaryExporter::class)->workout($record)),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->emptyStateHeading('Nessun allenamento')
            ->emptyStateDescription('Registra il primo con "Nuovo allenamento".');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkouts::route('/'),
            'create' => Pages\CreateWorkout::route('/nuovo'),
            'edit' => Pages\EditWorkout::route('/{record}'),
        ];
    }

    /**
     * Keep the exercises that already have repetitions and add the suggestions of the chosen type.
     *
     * @param  array<array{name?: ?string, reps?: ?array<mixed>}>  $current
     * @return array<string, array{name: ?string, reps: array<string, array{value: mixed}>}>
     */
    private static function mergeSuggestedExercises(array $current, ?WorkoutType $type): array
    {
        $kept = collect($current)
            ->map(fn (array $exercise): array => [
                'name' => $exercise['name'] ?? null,
                'reps' => array_map(fn (mixed $set): mixed => is_array($set) ? ($set['value'] ?? null) : $set, $exercise['reps'] ?? []),
            ])
            ->filter(fn (array $exercise): bool => array_filter($exercise['reps'], filled(...)) !== []);

        return $kept
            ->concat(collect($type?->suggestedExercises() ?? [])
                ->diff($kept->pluck('name'))
                ->map(fn (string $name): array => ['name' => $name, 'reps' => array_fill(0, self::DEFAULT_SETS, null)]))
            ->mapWithKeys(fn (array $exercise): array => [(string) Str::uuid() => [
                'name' => $exercise['name'],
                'reps' => collect($exercise['reps'])
                    ->mapWithKeys(fn (mixed $reps): array => [(string) Str::uuid() => ['value' => $reps]])
                    ->all(),
            ]])
            ->all();
    }

    /**
     * Exercises the user already logged, followed by the built-in ones.
     *
     * @return list<string>
     */
    private static function exerciseSuggestions(): array
    {
        return once(fn (): array => array_values(WorkoutExercise::query()
            ->whereRelation('workout', 'user_id', auth()->id())
            ->distinct()
            ->orderBy('name')
            ->pluck('name')
            ->concat(WorkoutType::allSuggestedExercises())
            ->unique()
            ->all()));
    }
}
