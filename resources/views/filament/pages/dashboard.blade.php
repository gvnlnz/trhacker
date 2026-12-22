<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-2">
        <x-filament::section>
            <x-slot name="heading">{{ $monthLabel }}</x-slot>
            <x-slot name="description">{{ $trainedCount }} {{ $trainedCount === 1 ? 'giorno di allenamento' : 'giorni di allenamento' }}, {{ $restCount }} di riposo</x-slot>
            <x-slot name="afterHeader">
                <div class="flex items-center gap-1">
                    <x-filament::icon-button icon="heroicon-m-chevron-left" color="gray" label="Mese precedente" wire:click="changeMonth(-1)" />
                    <x-filament::icon-button icon="heroicon-m-chevron-right" color="gray" label="Mese successivo" wire:click="changeMonth(1)" />
                </div>
            </x-slot>

            <div class="grid grid-cols-7 gap-1 text-center text-sm">
                @foreach (['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom'] as $weekday)
                    <div class="py-1 text-xs font-medium text-gray-500 dark:text-gray-400">{{ $weekday }}</div>
                @endforeach

                @foreach ($days as $day)
                    <button
                        type="button"
                        wire:key="day-{{ $day['date'] }}"
                        wire:click="selectDate('{{ $day['date'] }}')"
                        aria-label="{{ $day['label'] }}{{ $day['isTrained'] ? ', allenamento' : ($day['isRest'] ? ', riposo' : '') }}{{ $day['hasMeals'] ? ', pasti registrati' : '' }}"
                        aria-pressed="{{ $day['isSelected'] ? 'true' : 'false' }}"
                        @class([
                            'relative flex h-11 items-center justify-center rounded-lg transition focus-visible:outline-2 focus-visible:outline-primary-600',
                            'opacity-40' => ! $day['inMonth'],
                            'bg-primary-600 font-semibold text-white hover:bg-primary-500' => $day['isTrained'],
                            'bg-gray-100 text-gray-500 hover:bg-gray-200 dark:bg-white/5 dark:text-gray-400 dark:hover:bg-white/10' => $day['isRest'],
                            'text-gray-950 hover:bg-gray-50 dark:text-white dark:hover:bg-white/5' => ! $day['isTrained'] && ! $day['isRest'],
                            'ring-2 ring-gray-950 dark:ring-white' => $day['isSelected'],
                            'underline underline-offset-4' => $day['isToday'],
                        ])
                    >
                        {{ $day['number'] }}
                        @if ($day['hasMeals'])
                            <span @class(['absolute bottom-1 size-1.5 rounded-full', 'bg-white' => $day['isTrained'], 'bg-amber-500' => ! $day['isTrained']])></span>
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400" aria-hidden="true">
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-primary-600"></span>Allenamento</span>
                <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-gray-200 dark:bg-white/10"></span>Riposo</span>
                <span class="flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-amber-500"></span>Pasti registrati</span>
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">{{ $dayLabel }}</x-slot>

            <div class="space-y-6 text-sm">
                @forelse ($workouts as $workout)
                    <div wire:key="workout-{{ $workout->id }}">
                        <x-filament::link :href="\App\Filament\Pages\Training::getUrl(['date' => $workout->date->toDateString()])">
                            Allenamento: {{ $workout->type->getLabel() }}
                        </x-filament::link>
                        <ul class="mt-2 space-y-1">
                            @foreach ($workout->exercises as $exercise)
                                <li class="flex justify-between gap-4"><span>{{ $exercise->name }}</span><span class="tabular-nums text-gray-500 dark:text-gray-400">{{ implode(' · ', $exercise->reps) }}</span></li>
                            @endforeach
                        </ul>
                        @if ($workout->notes)
                            <p class="mt-2 whitespace-pre-line text-gray-500 dark:text-gray-400">{{ $workout->notes }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-gray-500 dark:text-gray-400">Nessun allenamento registrato.</p>
                @endforelse

                @forelse ($meals as $meal)
                    <div wire:key="meal-{{ $meal->id }}">
                        <h3 class="font-medium text-gray-950 dark:text-white">{{ $meal->label() }}</h3>
                        <p class="text-gray-500 dark:text-gray-400">{{ $meal->foods->pluck('name')->join(', ') }}</p>
                    </div>
                @empty
                    <p class="text-gray-500 dark:text-gray-400">Nessun pasto registrato.</p>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
