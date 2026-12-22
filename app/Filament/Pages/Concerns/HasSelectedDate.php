<?php

namespace App\Filament\Pages\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Url;

trait HasSelectedDate
{
    #[Url]
    public string $date = '';

    public function mountHasSelectedDate(): void
    {
        $this->date = $this->normalizeDate($this->date);
    }

    public function selectedDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->normalizeDate($this->date));
    }

    /**
     * Dates come from the URL or the browser: anything that is not a real day becomes today.
     */
    protected function normalizeDate(?string $date): string
    {
        return Date::hasFormatWithModifiers((string) $date, 'Y-m-d') && CarbonImmutable::parse($date)->toDateString() === $date
            ? $date
            : today()->toDateString();
    }
}
