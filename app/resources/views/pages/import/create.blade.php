<x-app-layout title="Importar capturas">
<div class="max-w-3xl mx-auto" x-data="bulkImport({{ $max }})" x-on:paste.window="onPaste($event)">
    <x-page-header title="Importar capturas de todas tus cuentas" :back="route('accounts.index')" />

    @if(! $configured)
    <x-card class="text-center py-10 px-6">
        <p class="text-sm text-[#878787]">El análisis de imágenes no está configurado (falta la API key de visión).</p>
    </x-card>
    @else
    <x-card class="p-4 sm:p-5 space-y-4">
        <p class="text-sm text-[#878787]">
            Sube juntas las capturas de todos tus bancos y tarjetas, en el orden que sea. Reconozco de qué cuenta es cada una,
            quito lo que ya está registrado y uno en una sola transferencia lo que sale de una cuenta tuya y llega a otra.
            Al final confirmas todo en una sola pantalla.
        </p>

        {{-- Zona para agregar: toque, arrastrar o pegar --}}
        <label x-show="items.length < max && !busy"
               x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
               x-on:drop.prevent="dragging = false; add($event.dataTransfer.files)"
               x-bind:class="dragging ? 'border-[#76a72b] bg-[#76a72b]/5' : 'border-[#ababab]/40'"
               class="flex flex-col items-center justify-center gap-2 min-h-[140px] rounded-2xl border-2 border-dashed cursor-pointer hover:border-[#76a72b] transition-colors text-center px-4">
            <input type="file" accept="image/*" multiple class="sr-only" x-on:change="add($event.target.files); $event.target.value = ''">
            <span class="w-11 h-11 rounded-full bg-[#76a72b]/10 text-positive flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            </span>
            <span class="text-sm font-semibold text-[#373737] dark:text-white" x-text="items.length ? 'Agregar más capturas' : 'Elegir capturas'"></span>
            <span class="hidden sm:block text-xs text-[#878787]">También puedes arrastrarlas o pegarlas con ⌘V</span>
        </label>

        {{-- Cada captura con lo que se detectó --}}
        <ul class="space-y-2" x-show="items.length">
            <template x-for="(item, i) in items" x-bind:key="item.url">
                <li class="flex items-center gap-3 rounded-xl border border-[#ababab]/20 p-2">
                    <img x-bind:src="item.url" alt="" class="w-11 h-16 rounded-lg object-cover object-top bg-[#efeded] flex-shrink-0">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-[#373737] dark:text-white truncate" x-text="`Captura ${i + 1}`"></p>
                        <p class="text-xs" x-bind:class="{
                                'text-[#878787]': item.status === 'pending' || item.status === 'reading',
                                'text-positive': item.status === 'done' && item.account,
                                'text-warn': item.status === 'done' && !item.account,
                                'text-negative': item.status === 'error',
                           }" x-text="statusText(item)"></p>
                    </div>
                    <svg x-show="item.status === 'reading'" class="w-4 h-4 animate-spin text-[#878787] flex-shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                    <button type="button" data-no-spinner="true" x-on:click="remove(i)" x-show="!busy" aria-label="Quitar captura"
                        class="w-11 h-11 flex items-center justify-center rounded-full text-[#878787] hover:text-negative hover:bg-red-500/10 transition-colors flex-shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </li>
            </template>
        </ul>

        <p x-show="error" x-text="error" class="text-sm text-negative"></p>

        <div class="flex items-center gap-3 pt-1">
            <span class="text-xs text-[#878787] tabular-nums flex-shrink-0" x-text="busy ? `${finished} de ${items.length} leídas` : `${items.length} de ${max}`"></span>
            <button type="button" data-no-spinner="true" x-on:click="submit()" x-bind:disabled="!items.length || busy"
                class="flex-1 min-h-[44px] rounded-xl bg-[#76a72b] hover:bg-[#659220] text-white text-sm font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <svg x-show="busy" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="busy ? 'Leyendo capturas…' : (items.length === 1 ? 'Analizar 1 captura' : `Analizar ${items.length} capturas`)"></span>
            </button>
        </div>
    </x-card>
    @endif
</div>

@push('scripts')
<script>
/**
 * Importación de varias cuentas: reduce cada captura en el navegador y la manda
 * sola (dos a la vez) para no topar con el tiempo límite del servidor. Al
 * terminar abre la revisión de todo el lote.
 */
function bulkImport(max) {
    const token = () => document.querySelector('meta[name="csrf-token"]').content;

    return {
        max, items: [], busy: false, dragging: false, error: '', finished: 0,

        add(files) {
            this.error = '';
            for (const file of Array.from(files || [])) {
                if (!file.type.startsWith('image/')) continue;
                if (this.items.length >= this.max) { this.error = `Máximo ${this.max} capturas por importación.`; break; }
                this.items.push({ file, url: URL.createObjectURL(file), status: 'pending', account: null, count: 0 });
            }
        },
        remove(i) {
            URL.revokeObjectURL(this.items[i].url);
            this.items.splice(i, 1);
        },
        onPaste(e) {
            const files = Array.from(e.clipboardData?.files || []);
            if (files.length) { e.preventDefault(); this.add(files); }
        },
        statusText(item) {
            switch (item.status) {
                case 'reading': return 'Leyendo…';
                case 'done':
                    if (!item.account) return `${item.count} movimientos · no supe de qué cuenta es, te pregunto al final`;
                    return `${item.account} · ${item.count} ${item.count === 1 ? 'movimiento' : 'movimientos'}`;
                case 'error': return 'No se pudo leer esta captura';
                default: return 'En espera';
            }
        },
        compress(file) {
            return new Promise(resolve => {
                const img = new Image();
                img.onload = () => {
                    const scale  = Math.min(1, 1200 / img.width);
                    const canvas = document.createElement('canvas');
                    canvas.width  = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#fff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob(blob => resolve(blob || file), 'image/jpeg', 0.85);
                };
                img.onerror = () => resolve(file);
                img.src = URL.createObjectURL(file);
            });
        },
        async post(url, data) {
            data.append('_token', token());
            const res = await fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(res.status);
            return res.json();
        },
        async read(batch, i) {
            const item = this.items[i];
            item.status = 'reading';
            const image = await this.compress(item.file);

            // Dos intentos: la lectura a veces tarda más de la cuenta
            for (let attempt = 0; attempt < 2; attempt++) {
                try {
                    const data = new FormData();
                    data.append('index', i);
                    data.append('image', image, `captura-${i + 1}.jpg`);
                    const r = await this.post(`{{ url('/import') }}/${batch}/scan`, data);
                    Object.assign(item, { status: r.ok ? 'done' : 'error', account: r.account, count: r.count });
                    break;
                } catch (e) {
                    item.status = 'error';
                }
            }
            this.finished++;
        },
        async submit() {
            if (!this.items.length || this.busy) return;
            this.busy = true; this.error = ''; this.finished = 0;
            this.items.forEach(it => { it.status = 'pending'; });

            let batch;
            try {
                const data = new FormData();
                data.append('count', this.items.length);
                batch = (await this.post('{{ route('import.start') }}', data)).batch;
            } catch (e) {
                this.busy = false;
                this.error = 'No se pudo iniciar la importación. Revisa tu conexión e inténtalo de nuevo.';
                return;
            }

            // Dos lecturas a la vez: más rápido sin saturar al lector
            let next = 0;
            const worker = async () => { while (next < this.items.length) { await this.read(batch, next++); } };
            await Promise.all([worker(), worker()]);

            if (this.items.every(it => it.status === 'error')) {
                this.busy = false;
                this.error = 'No pude leer ninguna captura. Inténtalo de nuevo en un momento.';
                return;
            }

            window.location.href = `{{ url('/import') }}/${batch}`;
        },
    };
}
</script>
@endpush
</x-app-layout>
