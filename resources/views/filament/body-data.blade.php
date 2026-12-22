{{-- Peso, età e altezza vivono solo nel localStorage: nessun campo di questo file va legato a Livewire. --}}
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    window.trhacker = {
        storageKey: 'trhacker.body-data.' + @js(auth()->id()),

        /** null finché l'utente non ha risposto, {} se ha saltato. */
        readBodyData() {
            try {
                const data = JSON.parse(localStorage.getItem(this.storageKey))

                return data && typeof data === 'object' ? data : null
            } catch {
                return null
            }
        },

        writeBodyData(data) {
            localStorage.setItem(this.storageKey, JSON.stringify(data))
        },

        withBodyData(text, format) {
            const { weight, age, height } = this.readBodyData() ?? {}

            if (! weight && ! age && ! height) {
                return text
            }

            if (format === 'json') {
                return JSON.stringify({
                    ...JSON.parse(text),
                    body: { weight_kg: weight ?? null, age: age ?? null, height_cm: height ?? null },
                }, null, 4)
            }

            return text.trimEnd() + '\n\n## Dati fisici\n\n' + [
                weight && `- Peso: ${weight} kg`,
                age && `- Età: ${age} anni`,
                height && `- Altezza: ${height} cm`,
            ].filter(Boolean).join('\n') + '\n'
        },

        copyExport(text, format) {
            return this.copy(this.withBodyData(text, format))
        },

        async copy(text) {
            try {
                await this.writeToClipboard(text)
                new FilamentNotification().title('Copiato negli appunti').success().send()
            } catch {
                new FilamentNotification().title('Copia non riuscita').body('Il browser ha bloccato gli appunti.').danger().send()
            }
        },

        async writeToClipboard(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text)
            }

            // navigator.clipboard non esiste fuori da HTTPS e localhost.
            const textarea = Object.assign(document.createElement('textarea'), { value: text })
            textarea.style.cssText = 'position:fixed;opacity:0'
            document.body.append(textarea)
            textarea.select()
            const copied = document.execCommand('copy')
            textarea.remove()

            if (! copied) {
                throw new Error('copy failed')
            }
        },
    }
</script>

<div
    x-data="{
        weight: null,
        age: null,
        height: null,
        load() {
            const data = window.trhacker.readBodyData() ?? {}
            this.weight = data.weight ?? null
            this.age = data.age ?? null
            this.height = data.height ?? null
        },
        store(data) {
            window.trhacker.writeBodyData(data)
            this.load()
            $dispatch('close-modal', { id: 'body-data' })
        },
        save() {
            const entries = { weight: this.weight, age: this.age, height: this.height }
            this.store(Object.fromEntries(Object.entries(entries).filter(([, value]) => value)))
        },
    }"
    x-init="
        load()
        if (window.trhacker.readBodyData() === null) {
            setTimeout(() => $dispatch('open-modal', { id: 'body-data' }), 300)
        }
    "
>
    <x-filament::modal id="body-data" width="md" :close-by-clicking-away="false" :close-button="false">
        <x-slot name="heading">Vuoi inserire peso, età e altezza?</x-slot>
        <x-slot name="description">Sono facoltativi e restano solo in questo browser. Vengono aggiunti ai dati quando usi i pulsanti "Copia dati".</x-slot>

        <form x-on:submit.prevent="save()" class="space-y-4">
            @foreach ([
                ['weight', 'Peso (kg)', 20, 400, '0.1'],
                ['age', 'Età (anni)', 1, 120, '1'],
                ['height', 'Altezza (cm)', 50, 260, '1'],
            ] as [$field, $label, $min, $max, $step])
                <label class="block space-y-2 text-sm font-medium text-gray-950 dark:text-white">
                    <span class="block">{{ $label }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input type="number" inputmode="decimal" :min="$min" :max="$max" :step="$step" x-model.number="{{ $field }}" />
                    </x-filament::input.wrapper>
                </label>
            @endforeach

            <div class="flex flex-wrap gap-3">
                <x-filament::button type="submit">Salva nel browser</x-filament::button>
                <x-filament::button color="gray" x-on:click="store({})" x-show="! weight && ! age && ! height">Non ora</x-filament::button>
                <x-filament::button color="danger" outlined x-on:click="store({})" x-show="weight || age || height" x-cloak>Cancella dati</x-filament::button>
            </div>
        </form>
    </x-filament::modal>
</div>
