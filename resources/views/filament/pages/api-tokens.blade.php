<x-filament-panels::page>
    @if ($plainTextToken)
        <x-filament::section>
            <x-slot name="heading">Copia il token adesso</x-slot>
            <x-slot name="description">Non sarà più visibile dopo aver lasciato la pagina.</x-slot>

            <div class="flex flex-wrap items-center gap-3">
                <code class="break-all rounded bg-gray-100 px-2 py-1 text-sm dark:bg-white/5">{{ $plainTextToken }}</code>
                <x-filament::button size="sm" color="gray" x-on:click="window.trhacker.copy({{ \Illuminate\Support\Js::from($plainTextToken) }})">Copia</x-filament::button>
            </div>
        </x-filament::section>
    @endif

    {{ $this->table }}

    <x-filament::section>
        <x-slot name="heading">Come si usa</x-slot>
        <x-slot name="description">Invia il token nell'header Authorization. Aggiungi ?format=markdown per avere Markdown invece di JSON.</x-slot>

        <div class="space-y-4 text-sm">
            <pre class="overflow-x-auto rounded bg-gray-100 p-3 dark:bg-white/5">curl -H "Authorization: Bearer IL_TUO_TOKEN" "{{ route('api.v1.days.show', ['date' => today()->toDateString()]) }}?format=markdown"</pre>
            <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-[auto_1fr]">
                @foreach ([
                    '/api/v1/days/AAAA-MM-GG' => 'Allenamenti e pasti di una giornata',
                    '/api/v1/days/AAAA-MM-GG/workouts' => 'Solo gli allenamenti della giornata',
                    '/api/v1/days/AAAA-MM-GG/meals' => 'Solo i pasti della giornata',
                    '/api/v1/workouts?from=…&to=…' => 'Elenco degli allenamenti, con date facoltative',
                    '/api/v1/workouts/ID' => 'Un allenamento in particolare',
                ] as $endpoint => $description)
                    <dt><code>{{ $endpoint }}</code></dt>
                    <dd class="text-gray-500 dark:text-gray-400">{{ $description }}</dd>
                @endforeach
            </dl>
            <p class="text-gray-500 dark:text-gray-400">Peso, età e altezza restano nel browser e non compaiono mai nell'API.</p>
        </div>
    </x-filament::section>
</x-filament-panels::page>
