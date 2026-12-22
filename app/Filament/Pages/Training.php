<?php

namespace App\Filament\Pages;

use App\Actions\SaveDailyWorkouts;
use App\Filament\Actions\CopyExportAction;
use App\Filament\Pages\Concerns\EditsSelectedDay;
use App\Filament\Resources\Workouts\WorkoutResource;
use App\Models\Workout;
use App\Services\DiaryExporter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Locked;

/**
 * @property-read Schema $form
 */
class Training extends Page
{
    use EditsSelectedDay;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?string $navigationLabel = 'Allenamenti';

    protected static ?string $title = 'Allenamenti';

    protected static ?string $slug = 'allenamento';

    protected static ?int $navigationSort = 2;

    /**
     * @var list<int>
     */
    #[Locked]
    public array $loadedWorkoutIds = [];

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Repeater::make('workouts')
                ->hiddenLabel()
                ->defaultItems(1)
                ->reorderable(false)
                ->addActionLabel('Aggiungi un altro allenamento')
                ->deleteAction(fn (Action $action): Action => $action->requiresConfirmation())
                ->schema([
                    Hidden::make('id'),
                    WorkoutResource::typeField()
                        ->required(fn (callable $get): bool => filled($get('id')) || filled($get('notes')) || filled($get('exercises'))),
                    WorkoutResource::exercisesField()
                        ->helperText(WorkoutResource::EXERCISES_HELP),
                    WorkoutResource::notesField(),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CopyExportAction::make('Copia dati allenamento', fn (): array => app(DiaryExporter::class)->day(auth()->user(), $this->selectedDate()->toDateString(), withMeals: false))
                ->button(),
            $this->saveAction(),
        ];
    }

    protected function persist(bool $isExplicit): void
    {
        app(SaveDailyWorkouts::class)->handle(
            auth()->user(),
            $this->selectedDate()->toDateString(),
            $this->form->getState()['workouts'] ?? [],
            $this->loadedWorkoutIds,
            keepEmpty: $isExplicit,
        );
    }

    protected function savedMessage(): string
    {
        return 'Allenamenti salvati';
    }

    protected function fillForm(): void
    {
        $workouts = auth()->user()->workouts()->with('exercises')
            ->whereDate('date', $this->selectedDate())
            ->oldest('id')
            ->get();
        $this->loadedWorkoutIds = array_values($workouts->map(fn (Workout $workout): int => $workout->id)->all());

        // Without data the form shows its default: one blank workout, ready to be filled.
        $this->form->fill($workouts->isEmpty() ? null : [
            'workouts' => $workouts->map(fn (Workout $workout): array => [
                'id' => $workout->id,
                'type' => $workout->type->value,
                'notes' => $workout->notes,
                'exercises' => WorkoutResource::exercisesFormState($workout),
            ])->all(),
        ]);
    }
}
