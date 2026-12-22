<?php

namespace App\Filament\Pages;

use App\Filament\Actions\CopyExportAction;
use App\Filament\Pages\Concerns\HasSelectedDate;
use App\Models\Meal;
use App\Models\Workout;
use App\Services\DiaryExporter;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class Dashboard extends Page
{
    use HasSelectedDate;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Diario';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.dashboard';

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function getTitle(): string|Htmlable
    {
        return 'Diario';
    }

    public function selectDate(string $date): void
    {
        $this->date = $this->normalizeDate($date);
    }

    public function changeMonth(int $months): void
    {
        $this->date = $this->selectedDate()->startOfMonth()->addMonths($months <=> 0)->toDateString();
    }

    /**
     * @return array<Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CopyExportAction::make('Copia dati giornata', fn (): array => app(DiaryExporter::class)->day(auth()->user(), $this->selectedDate()->toDateString()))
                ->button(),
            Action::make('meals')
                ->label('Segna pasti')
                ->color('gray')
                ->icon(Heroicon::OutlinedCake)
                ->url(fn (): string => Nutrition::getUrl(['date' => $this->date])),
            Action::make('workouts')
                ->label('Segna allenamento')
                ->icon(Heroicon::OutlinedFire)
                ->url(fn (): string => Training::getUrl(['date' => $this->date])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $selected = $this->selectedDate();
        $start = $selected->startOfMonth()->startOfWeek(CarbonImmutable::MONDAY);
        $end = $selected->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);
        $user = auth()->user();

        $workoutsByDate = $user->workouts()->with('exercises')
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
            ->oldest('id')->get()
            ->groupBy(fn (Workout $workout): string => $workout->date->toDateString());
        $mealsByDate = $user->meals()->with('foods')
            ->whereDate('date', '>=', $start)->whereDate('date', '<=', $end)
            ->orderBy('position')->get()
            ->groupBy(fn (Meal $meal): string => $meal->date->toDateString());
        $firstWorkoutDate = $user->workouts()->min('date');

        $days = [];

        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $key = $day->toDateString();
            $isTrained = $workoutsByDate->has($key);

            $days[] = [
                'date' => $key,
                'number' => $day->day,
                'label' => $day->translatedFormat('l j F Y'),
                'inMonth' => $day->month === $selected->month,
                'isToday' => $day->isToday(),
                'isSelected' => $day->isSameDay($selected),
                'isTrained' => $isTrained,
                'isRest' => ! $isTrained && $firstWorkoutDate !== null && $day->isBefore(today()) && $day->isAfter(CarbonImmutable::parse($firstWorkoutDate)),
                'hasMeals' => $mealsByDate->has($key),
            ];
        }

        $monthDays = collect($days)->where('inMonth', true);

        return [
            'monthLabel' => Str::ucfirst($selected->translatedFormat('F Y')),
            'dayLabel' => Str::ucfirst($selected->translatedFormat('l j F Y')),
            'days' => $days,
            'trainedCount' => $monthDays->where('isTrained', true)->count(),
            'restCount' => $monthDays->where('isRest', true)->count(),
            'workouts' => $workoutsByDate->get($selected->toDateString(), new Collection),
            'meals' => $mealsByDate->get($selected->toDateString(), new Collection),
        ];
    }
}
