<?php

namespace App\Filament\Pages\Concerns;

use App\Filament\Pages\Dashboard;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;

/**
 * A page with a form about one day, which can be browsed day by day.
 */
trait EditsSelectedDay
{
    use HasSelectedDate;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    abstract protected function fillForm(): void;

    /**
     * @param  bool  $isExplicit  False when saving only because the user is moving to another day.
     */
    abstract protected function persist(bool $isExplicit): void;

    abstract protected function savedMessage(): string;

    public function mount(): void
    {
        $this->date = $this->normalizeDate($this->date);
        $this->fillForm();
    }

    public function getView(): string
    {
        return 'filament.pages.daily-form';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return Str::ucfirst($this->selectedDate()->translatedFormat('l j F Y'));
    }

    public function save(): void
    {
        $this->persist(isExplicit: true);

        Notification::make()->title($this->savedMessage())->success()->send();

        $this->redirect(Dashboard::getUrl(['date' => $this->selectedDate()->toDateString()]));
    }

    /**
     * Save what is on screen before moving, so switching day never loses data.
     */
    public function goToDate(string $date): void
    {
        $this->persist(isExplicit: false);
        $this->date = $this->normalizeDate($date);
        $this->fillForm();
    }

    public function shiftDate(int $days): void
    {
        $this->goToDate($this->selectedDate()->addDays($days <=> 0)->toDateString());
    }

    protected function saveAction(): Action
    {
        return Action::make('save')->label('Salva')->action('save');
    }
}
