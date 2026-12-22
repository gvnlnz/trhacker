<x-filament-panels::page>
    <div class="flex flex-wrap items-center gap-2">
        <x-filament::icon-button icon="heroicon-m-chevron-left" color="gray" label="Giorno precedente" wire:click="shiftDate(-1)" />
        <x-filament::input.wrapper>
            <x-filament::input
                type="date"
                aria-label="Giorno"
                value="{{ $date }}"
                wire:key="date-{{ $date }}"
                x-on:change="const chosen = $event.target.value; $event.target.value = $wire.date; $wire.goToDate(chosen)"
            />
        </x-filament::input.wrapper>
        <x-filament::icon-button icon="heroicon-m-chevron-right" color="gray" label="Giorno successivo" wire:click="shiftDate(1)" />
        <span class="text-sm text-gray-500 dark:text-gray-400">Cambiando giorno i dati vengono salvati.</span>
    </div>

    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <x-filament::button type="submit">Salva</x-filament::button>
    </form>
</x-filament-panels::page>
