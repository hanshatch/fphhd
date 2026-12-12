<x-app-layout :title="$account->name">

@php
$typeConfig = [
    'income'   => ['sign' => '+', 'color' => 'var(--fp-positive)', 'label' => 'Ingreso'],
    'interest' => ['sign' => '+', 'color' => 'var(--fp-positive)', 'label' => 'Interés'],
    'expense'  => ['sign' => '-', 'color' => 'var(--fp-negative)', 'label' => 'Egreso'],
    'fee'      => ['sign' => '-', 'color' => 'var(--fp-negative)', 'label' => 'Comisión'],
    'transfer' => ['sign' => '',  'color' => '#878787', 'label' => 'Transferencia'],
];

$isCredit   = $account->type === 'credit';
$balanceColor = $isCredit
    ? ((float)$balance > 0 ? '#ef4444' : '#76a72b')
    : ((float)$balance >= 0 ? '#76a72b' : '#ef4444');

$now = now();

// Prellenado del modal desde una liga externa (ej. Telegram): ?new=1&description=…&date=…&type=…
$prefill = collect(request()->only(['description', 'date', 'type']))->filter()
    ->map(fn ($v, $k) => '&' . $k . '=' . rawurlencode((string) $v))->implode('');
@endphp

{{-- ── Header de cuenta ─────────────────────────────────────────── --}}
@php
$typeLabels = [
    'debit'      => 'Cuenta bancaria',
    'credit'     => 'Tarjeta de crédito',
    'savings'    => 'Caja de ahorro',
    'investment' => 'Inversión',
    'cash'       => 'Efectivo',
];
$card        = $isCredit ? $account->creditCard : null;
$accentColor = $account->color ?? '#76a72b';
$usedPct     = ($card && (float) $card->credit_limit > 0)
    ? min(100, (int) round(((float) abs($balance) / (float) $card->credit_limit) * 100))
    : null;
@endphp
<div class="mb-5">
    <x-page-header :title="$account->name" :back="route('accounts.index')" />

    {{-- Card de saldo --}}
    <div class="relative overflow-hidden rounded-2xl p-5 text-white shadow-lg mb-3"
         style="background: linear-gradient(135deg, {{ $accentColor }} 0%, color-mix(in srgb, {{ $accentColor }} 70%, #000) 100%)">
        {{-- Decoración --}}
        <div class="pointer-events-none absolute -right-10 -top-14 w-44 h-44 rounded-full bg-white/10"></div>
        <div class="pointer-events-none absolute -right-2 top-16 w-24 h-24 rounded-full bg-white/5"></div>

        <div class="relative flex items-center gap-3">
            @if($account->logo_path)
            <img src="{{ $account->logoUrl() }}" alt="{{ $account->name }}"
                 class="w-12 h-12 rounded-xl object-contain bg-white p-1.5 shadow-sm flex-shrink-0">
            @else
            <div class="w-12 h-12 rounded-xl bg-white/20 backdrop-blur flex items-center justify-center font-bold text-xl flex-shrink-0">
                {{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}
            </div>
            @endif
            <div class="min-w-0 flex-1">
                {{-- El nombre ya va en el título de la página: aquí, de qué cuenta se trata --}}
                <p class="font-bold text-base leading-tight truncate">{{ $typeLabels[$account->type] ?? ucfirst($account->type) }}</p>
                <p class="text-white/70 text-xs mt-0.5 truncate">
                    @if($account->institution && $account->institution !== 'other')
                        {{ $account->institutionLabel() }}
                    @endif
                    @if($account->bank_last4) · ••{{ $account->bank_last4 }}@endif
                </p>
            </div>
            <a href="{{ route('accounts.edit', $account) }}" title="Editar cuenta"
               class="w-11 h-11 -mr-2 -mt-1 flex items-center justify-center rounded-full text-white/80 hover:text-white hover:bg-white/15 transition-colors flex-shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </a>
        </div>

        <div class="relative mt-5">
            <p class="text-white/70 text-xs font-semibold uppercase tracking-wider">{{ $isCredit ? (bccomp((string) $balance, '0', 2) < 0 ? 'Saldo a favor' : 'Saldo deudor') : 'Saldo disponible' }}</p>
            <p class="text-[34px] leading-none font-bold tabular-nums mt-1.5">
                {{-- Débito en negativo = sobregiro o captura incompleta: debe verse el signo --}}
                @if(! $isCredit && bccomp((string) $balance, '0', 2) < 0)−@endif${{ number_format(abs((float)$balance), 2) }}
                <span class="text-sm font-normal text-white/60 ml-1">MXN</span>
            </p>
        </div>

        @if($card && ($card->statement_day || $card->payment_day || $usedPct !== null))
        <div class="relative mt-4 pt-3 border-t border-white/15 flex flex-wrap gap-x-4 gap-y-1 text-xs text-white/80">
            @if($card->statement_day)
                <span><span class="text-white/50">Corte</span> día {{ $card->statement_day }}</span>
            @endif
            @if($card->payment_day)
                <span><span class="text-white/50">Pago</span> día {{ $card->payment_day }}</span>
            @endif
            @if($usedPct !== null)
                <span class="ml-auto tabular-nums"><span class="text-white/50">Límite</span> ${{ number_format((float) $card->credit_limit, 0) }} · {{ $usedPct }}%</span>
            @endif
        </div>
        @if($usedPct !== null)
        <div class="relative mt-2 h-1.5 rounded-full bg-white/15 overflow-hidden">
            <div class="h-full rounded-full bg-white/80" style="width: {{ $usedPct }}%"></div>
        </div>
        @endif
        @endif
    </div>

    {{-- Acciones rápidas --}}
    <div class="grid grid-cols-3 gap-2" x-data>
        <button type="button" data-no-spinner="true" x-on:click="$dispatch('new-tx')"
            class="group flex flex-col items-center justify-center gap-1.5 min-h-[76px] px-2 py-3 rounded-2xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/20 dark:border-white/10 shadow-sm hover:border-[#76a72b]/60 hover:shadow transition-[border-color,box-shadow,transform] duration-150 ease-snappy active:scale-[0.97]">
            <span class="w-9 h-9 rounded-full bg-[#76a72b]/10 text-positive flex items-center justify-center group-hover:bg-[#76a72b] group-hover:text-white transition-colors">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            </span>
            <span class="text-xs font-semibold text-[#373737] dark:text-white text-center leading-tight">Nuevo movimiento</span>
        </button>

        <a href="{{ route('accounts.adjust.show', $account) }}"
           class="group flex flex-col items-center justify-center gap-1.5 min-h-[76px] px-2 py-3 rounded-2xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/20 dark:border-white/10 shadow-sm hover:border-amber-400/60 hover:shadow transition-[border-color,box-shadow,transform] duration-150 ease-snappy active:scale-[0.97]">
            <span class="w-9 h-9 rounded-full bg-amber-500/10 text-warn flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition-colors">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
            </span>
            <span class="text-xs font-semibold text-[#373737] dark:text-white text-center leading-tight">Ajustar saldo</span>
        </a>

        {{-- Importar capturas: abre el modal para juntar varias imágenes --}}
        <button type="button" data-no-spinner="true" x-on:click="$dispatch('open-import')"
            class="group flex flex-col items-center justify-center gap-1.5 min-h-[76px] px-2 py-3 rounded-2xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/20 dark:border-white/10 shadow-sm hover:border-blue-400/60 hover:shadow transition-[border-color,box-shadow,transform] duration-150 ease-snappy active:scale-[0.97]">
            <span class="w-9 h-9 rounded-full bg-blue-500/10 text-blue-500 flex items-center justify-center group-hover:bg-blue-500 group-hover:text-white transition-colors">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
            <span class="text-xs font-semibold text-[#373737] dark:text-white text-center leading-tight">Importar captura</span>
        </button>
    </div>
</div>

{{-- ── Modal: importar capturas del estado de cuenta ───────────── --}}
<div x-data="importCaptures('{{ route('accounts.import.upload', $account) }}')"
     x-on:open-import.window="open = true"
     x-on:keydown.escape.window="if (open && !busy) requestClose()"
     x-on:paste.window="if (open && !busy) onPaste($event)"
     x-show="open" x-cloak x-transition:leave="transition duration-150"
     class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/50" x-on:click="if (!busy) requestClose()" x-show="open" x-transition:enter="transition-opacity ease-snappy duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-snappy duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <div class="relative w-full sm:max-w-lg bg-white dark:bg-[#2a2a2a] rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] flex flex-col"
         x-show="open" x-transition:enter="transition ease-snappy duration-200" x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-[0.96] sm:opacity-0" x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100" x-transition:leave="transition ease-snappy duration-150" x-transition:leave-start="translate-y-0 sm:scale-100 sm:opacity-100" x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-[0.98] sm:opacity-0">

        <div class="flex items-center justify-between px-5 py-4 border-b border-[#ababab]/15">
            <div>
                <h2 class="text-base font-bold text-[#373737] dark:text-white">Importar capturas</h2>
                <p class="text-xs text-[#878787]">{{ $account->displayLabel() }}</p>
            </div>
            <button type="button" data-no-spinner="true" x-on:click="requestClose()" x-bind:disabled="busy" aria-label="Cerrar"
                class="w-11 h-11 -mr-2 flex items-center justify-center rounded-full text-[#878787] hover:text-[#373737] hover:bg-[#efeded] dark:hover:bg-white/10 transition-colors disabled:opacity-40">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-5 overflow-y-auto space-y-4">
            <p class="text-sm text-[#878787]">
                Agrega todas las capturas del periodo, en una o varias tandas. Si se traslapan no pasa nada: los renglones repetidos se quitan solos.
            </p>

            {{-- Zona para agregar: toque, arrastrar o pegar --}}
            <label x-show="items.length < max && !busy"
                   x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                   x-on:drop.prevent="dragging = false; add($event.dataTransfer.files)"
                   x-bind:class="dragging ? 'border-blue-500 bg-blue-500/5' : 'border-[#ababab]/40'"
                   class="flex flex-col items-center justify-center gap-2 min-h-[120px] rounded-2xl border-2 border-dashed cursor-pointer hover:border-blue-400 transition-colors text-center px-4">
                <input type="file" accept="image/*" multiple class="sr-only" x-on:change="add($event.target.files); $event.target.value = ''">
                <span class="w-10 h-10 rounded-full bg-blue-500/10 text-blue-500 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                </span>
                <span class="text-sm font-semibold text-[#373737] dark:text-white" x-text="items.length ? 'Agregar más capturas' : 'Elegir capturas'"></span>
                <span class="hidden sm:block text-xs text-[#878787]">También puedes arrastrarlas o pegarlas con ⌘V</span>
            </label>

            {{-- Miniaturas en el orden en que se agregaron --}}
            <div class="grid grid-cols-3 gap-2" x-show="items.length">
                <template x-for="(item, i) in items" x-bind:key="item.url">
                    <div class="relative aspect-[9/16] max-w-full rounded-xl overflow-hidden bg-[#efeded] dark:bg-white/5 border border-[#ababab]/20">
                        <img x-bind:src="item.url" alt="" class="w-full h-full object-cover object-top">
                        <span class="absolute bottom-1 left-1 text-xs font-bold text-white bg-black/60 rounded-full px-1.5 py-0.5" x-text="i + 1"></span>
                        <button type="button" data-no-spinner="true" x-on:click="remove(i)" x-show="!busy" title="Quitar"
                            class="absolute top-1 right-1 w-8 h-8 flex items-center justify-center rounded-full bg-black/60 text-white hover:bg-red-500 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </template>
            </div>

            <p x-show="error" x-text="error" class="text-xs text-negative"></p>
        </div>

        <div class="px-5 py-4 border-t border-[#ababab]/15 flex items-center gap-3">
            <span class="text-xs text-[#878787] tabular-nums flex-shrink-0" x-text="`${items.length} de ${max}`"></span>
            <button type="button" data-no-spinner="true" x-on:click="submit()" x-bind:disabled="!items.length || busy"
                class="flex-1 min-h-[44px] rounded-xl bg-[#76a72b] hover:bg-[#659220] text-white text-sm font-semibold transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <svg x-show="busy" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="busy ? 'Analizando… puede tardar un minuto' : (items.length === 1 ? 'Analizar 1 captura' : `Analizar ${items.length} capturas`)"></span>
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
/**
 * Modal de importación: junta varias capturas (toque, arrastrar o pegar),
 * las reduce en el navegador (JPEG, máx. 1200 px de ancho) y las envía juntas.
 */
function importCaptures(url) {
    return {
        open: false, busy: false, dragging: false, error: '', max: 6, items: [],

        add(files) {
            this.error = '';
            for (const file of Array.from(files || [])) {
                if (!file.type.startsWith('image/')) continue;
                if (this.items.length >= this.max) { this.error = `Máximo ${this.max} capturas por análisis.`; break; }
                this.items.push({ file, url: URL.createObjectURL(file) });
            }
        },
        remove(i) {
            URL.revokeObjectURL(this.items[i].url);
            this.items.splice(i, 1);
            this.error = '';
        },
        onPaste(e) {
            const files = Array.from(e.clipboardData?.files || []);
            if (files.length) { e.preventDefault(); this.add(files); }
        },
        // Con capturas agregadas, cerrar pide confirmación para no perderlas
        requestClose() {
            if (document.body.dataset.confirmOpen) return;
            if (!this.items.length) return this.close();
            // En el siguiente ciclo: si no, el mismo Esc que lo pidió cerraría el modal de confirmación
            setTimeout(() => window.dispatchEvent(new CustomEvent('confirm-modal', { detail: {
                title: 'Descartar capturas', label: 'Descartar', onAccept: () => this.close(),
                message: this.items.length === 1 ? 'Agregaste 1 captura que aún no se analiza.' : `Agregaste ${this.items.length} capturas que aún no se analizan.`,
            }})));
        },
        close() {
            this.items.forEach(it => URL.revokeObjectURL(it.url));
            this.items = []; this.error = ''; this.open = false;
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
        async submit() {
            if (!this.items.length || this.busy) return;
            this.busy = true; this.error = '';
            try {
                const data = new FormData();
                data.append('_token', document.querySelector('meta[name="csrf-token"]').content);
                for (const [i, item] of this.items.entries()) {
                    data.append('images[]', await this.compress(item.file), `captura-${i + 1}.jpg`);
                }
                const res = await fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'Accept': 'text/html' } });
                if (!res.ok) throw new Error(res.status);
                window.location.href = res.url;
            } catch (e) {
                this.busy = false;
                this.error = 'No se pudieron enviar las capturas. Revisa tu conexión e inténtalo de nuevo.';
            }
        },
    };
}
</script>
@endpush

{{-- ── Modal de edición de movimiento ───────────────────────────── --}}
<div x-data="{
        open: false,
        loading: false,
        dirty: false,
        html: '',
        title: 'Editar movimiento',
        back: '{{ urlencode(route('accounts.show', $account, false)) }}',
        async load(url, title) {
            this.title = title;
            this.open = true;
            this.loading = true;
            this.dirty = false;
            this.html = '';
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            this.html = res.ok
                ? await res.text()
                : '<p class=\'text-sm text-negative\'>No se pudo cargar el formulario.</p>';
            this.loading = false;
        },
        edit(id) {
            return this.load('/transactions/' + id + '/edit-modal?redirect_to=' + this.back, 'Editar movimiento');
        },
        create() {
            return this.load('/transactions/create-modal?account_id={{ $account->id }}&redirect_to=' + this.back + '{{ $prefill }}', 'Nuevo movimiento');
        },
        // Cerrar con datos capturados pide confirmación (fondo, Esc o ✕);
        // «Cancelar» del formulario es explícito y cierra directo
        requestClose() {
            if (document.body.dataset.confirmOpen || !this.open) return;
            if (!this.dirty) return this.close();
            // En el siguiente ciclo: si no, el mismo Esc que lo pidió cerraría el modal de confirmación
            setTimeout(() => window.dispatchEvent(new CustomEvent('confirm-modal', { detail: {
                title: 'Descartar cambios', message: 'Lo que capturaste en este movimiento no se ha guardado.',
                label: 'Descartar', onAccept: () => this.close(),
            }})));
        },
        // El formulario se vacía al terminar la salida, no a media animación
        close() { this.open = false; setTimeout(() => { if (!this.open) this.html = ''; }, 160); }
     }"
     data-new-tx-modal
     x-on:edit-tx.window="edit($event.detail)"
     x-on:new-tx.window="create()"
     x-on:close-tx-modal="close()"
     x-on:keydown.escape.window="requestClose()"
     x-init="@if(request()->filled('edit')) edit({{ (int) request('edit') }}) @elseif(request()->boolean('new')) create() @endif">

    <div x-show="open" x-cloak x-transition:leave="transition duration-150" class="fixed inset-0 z-[60] flex items-end sm:items-center justify-center"
         role="dialog" aria-modal="true" aria-labelledby="tx-modal-title">
        <div class="absolute inset-0 bg-black/50" x-on:click="requestClose()" x-show="open" x-transition:enter="transition-opacity ease-snappy duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-snappy duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

        <div class="relative w-full sm:max-w-md bg-white dark:bg-[#2a2a2a] rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] sm:max-h-[85vh] flex flex-col"
             x-show="open" x-transition:enter="transition ease-snappy duration-200" x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-[0.96] sm:opacity-0" x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100" x-transition:leave="transition ease-snappy duration-150" x-transition:leave-start="translate-y-0 sm:scale-100 sm:opacity-100" x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-[0.98] sm:opacity-0">

            <div class="flex items-center justify-between px-5 py-4 border-b border-[#ababab]/15">
                <h2 id="tx-modal-title" class="text-base font-bold text-[#373737] dark:text-white" x-text="title"></h2>
                <button type="button" data-no-spinner="true" x-on:click="requestClose()" aria-label="Cerrar"
                    class="w-9 h-9 flex items-center justify-center rounded-full text-[#878787] hover:text-[#373737] hover:bg-[#efeded] dark:hover:bg-white/10 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto">
                {{-- Esqueleto con la forma del formulario: el modal no brinca de alto al cargar --}}
                <div x-show="loading" class="space-y-4 animate-pulse" aria-hidden="true">
                    <div class="grid grid-cols-4 gap-2">
                        <template x-for="i in 4"><div class="h-9 rounded-xl bg-[#efeded] dark:bg-white/10"></div></template>
                    </div>
                    <template x-for="h in ['h-[58px]', 'h-12', 'h-12', 'h-12']">
                        <div><div class="h-3.5 w-20 rounded bg-[#efeded] dark:bg-white/10 mb-2"></div><div class="rounded-xl bg-[#efeded] dark:bg-white/10" x-bind:class="h"></div></div>
                    </template>
                    <div class="flex gap-3 pt-1"><div class="flex-1 h-11 rounded-xl bg-[#efeded] dark:bg-white/10"></div><div class="flex-1 h-11 rounded-xl bg-[#efeded] dark:bg-white/10"></div></div>
                </div>
                <div x-html="html" x-on:input="dirty = true" x-on:change="dirty = true"></div>
            </div>
        </div>
    </div>
</div>

{{-- ── Movimientos agrupados ────────────────────────────────────── --}}
@if($grouped->isEmpty())
<x-card class="text-center py-12" x-data>
    <p class="text-[#878787] font-medium text-sm">Sin movimientos en esta cuenta</p>
    <x-btn type="button" data-no-spinner="true" x-on:click="$dispatch('new-tx')" class="mt-3 text-sm">
        Registrar primero
    </x-btn>
</x-card>
@else

@foreach($grouped as $monthKey => $txs)
@php
    $monthCarbon = \Illuminate\Support\Carbon::createFromFormat('Y-m', $monthKey);
    $isCurrentMonth = $monthKey === $now->format('Y-m');
    $isLastMonth    = $monthKey === $now->copy()->subMonth()->format('Y-m');
    $monthLabel = $isCurrentMonth
        ? 'Este mes'
        : ($isLastMonth ? 'Mes anterior' : $monthCarbon->translatedFormat('F Y'));

    $inSum  = $txs->whereIn('type', ['income','interest'])->sum(fn($t) => (float)$t->amount);
    $outSum = $txs->whereIn('type', ['expense','fee'])->sum(fn($t) => (float)$t->amount);
    // La franja de la agarradera solo ocupa lugar en los meses que tienen algún día reordenable
    $monthHasDrag = $txs->groupBy(fn ($t) => $t->date->toDateString())->contains(fn ($day) => $day->count() > 1);
@endphp

{{-- Cada mes se pliega: abierto el más reciente; los demás, con su resumen a la vista.
     Lo que abras se recuerda en la pestaña (la recarga al reordenar no los cierra). --}}
<div class="mt-4 first:mt-0" x-data="monthGroup('{{ $account->id }}-{{ $monthKey }}', {{ $loop->first ? 'true' : 'false' }})">
<button type="button" data-no-spinner="true" x-on:click="toggle()" :aria-expanded="open"
        class="w-full flex items-center gap-3 min-h-[52px] mb-1 text-left">
    <span class="flex-1 min-w-0">
        <span class="block text-xs font-bold text-[#878787] uppercase tracking-wider">{{ $monthLabel }}</span>
        <span class="block text-xs text-[#878787] tabular-nums">{{ $txs->count() }} {{ $txs->count() === 1 ? 'movimiento' : 'movimientos' }}</span>
    </span>
    <span class="text-right text-xs font-semibold tabular-nums">
        @if($inSum > 0)<span class="block text-positive">+${{ number_format($inSum, 2) }}</span>@endif
        @if($outSum > 0)<span class="block text-negative">-${{ number_format($outSum, 2) }}</span>@endif
    </span>
    <svg class="w-4 h-4 text-[#878787] flex-shrink-0 transition-transform duration-150" :class="open && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
</button>

<div x-show="open" x-cloak>
{{-- Los movimientos se agrupan por día: arrastrar solo reordena dentro
     del mismo día, que es como se concilia contra el estado de cuenta --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl overflow-hidden border border-[#ababab]/15 shadow-sm mb-1 [&>*:last-child>*:last-child]:border-b-0">
    @foreach($txs->groupBy(fn ($t) => $t->date->toDateString()) as $dayKey => $dayTxs)
    @php
        // Zebra por bloque de fecha: ayuda a leer dónde empieza y termina un día
        $isOddDay  = $loop->index % 2 === 1;
        $rowBg     = $isOddDay ? 'bg-[#f7f6f6] dark:bg-white/[0.03]' : 'bg-white dark:bg-[#2a2a2a]';
        $rowHover  = $isOddDay ? 'hover:bg-[#f0efef] dark:hover:bg-white/[0.06]' : 'hover:bg-[#f9f9f9] dark:hover:bg-white/5';
        $canDrag   = $dayTxs->count() > 1;
    @endphp
    <div data-day-group data-date="{{ $dayKey }}">
    @foreach($dayTxs as $tx)
    @php
        $isIncoming = $tx->entersAccount($account);
        $cfg = $isIncoming
            ? ['sign' => '+', 'color' => '#878787', 'label' => 'Transferencia recibida']
            : ($typeConfig[$tx->type] ?? $typeConfig['expense']);
        // El ícono se queda gris (es transferencia), pero el monto que entra va en verde
        $amountColor = $isIncoming ? 'var(--fp-positive)' : $cfg['color'];
        if ($tx->category) {
            $iconBg    = $tx->category->color;
            $iconLabel = mb_strtoupper(mb_substr($tx->category->name, 0, 1));
        } else {
            $iconBg    = $cfg['color'];
            $iconLabel = $tx->type === 'transfer' ? '⇄' : $cfg['sign'];
        }
    @endphp
    <div data-tx-row data-id="{{ $tx->id }}" x-data
         class="relative flex items-center gap-3 px-4 py-3 border-b border-[#ababab]/10 transition-colors group {{ $rowBg }} {{ $rowHover }}">

        {{-- Tocar la fila abre la edición; agarradera y acciones quedan encima --}}
        <button type="button" data-no-spinner="true" class="absolute inset-0" x-on:click="$dispatch('edit-tx', {{ $tx->id }})"
                aria-label="Editar {{ $tx->description ?: $cfg['label'] }}"></button>

        {{-- Agarradera: franja de toque a todo lo alto del renglón (36px de ancho, pegada al
             borde) con el ícono de seis puntos. Ocupa el mismo lugar en todos los renglones
             para que queden alineados; si el día tiene un solo movimiento queda vacía, y si ningún
             día del mes se puede reordenar no se reserva el espacio.
             En el menú «⋯» hay Subir / Bajar como alternativa al arrastre. --}}
        @if($canDrag)
        <button type="button" data-drag-handle data-no-spinner="true" aria-label="Arrastrar para acomodar dentro del día"
            class="tx-grip relative z-10 self-stretch -my-3 -ml-4 w-9 flex-shrink-0 flex items-center justify-center text-[#878787] cursor-grab touch-none select-none">
            <svg class="w-4 h-5" viewBox="0 0 16 20" fill="currentColor" aria-hidden="true">
                <circle cx="5" cy="4" r="1.6"/><circle cx="11" cy="4" r="1.6"/>
                <circle cx="5" cy="10" r="1.6"/><circle cx="11" cy="10" r="1.6"/>
                <circle cx="5" cy="16" r="1.6"/><circle cx="11" cy="16" r="1.6"/>
            </svg>
        </button>
        @elseif($monthHasDrag)
        <span aria-hidden="true" data-grip-spacer class="-ml-4 w-9 flex-shrink-0"></span>
        @endif


        <div class="w-10 h-10 rounded-[10px] flex items-center justify-center flex-shrink-0 text-white font-bold text-sm select-none"
             style="background-color: {{ $iconBg }}">
            {{ $iconLabel }}
        </div>

        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-[#373737] dark:text-white truncate" title="{{ $tx->description ?: $cfg['label'] }}">
                {{ $tx->description ?: $cfg['label'] }}
            </p>
            <p class="mt-0.5 text-xs text-[#878787] truncate">
                {{ $tx->date->translatedFormat('d M') }}@if(! $tx->isPendingTransfer())@if($isIncoming) · ← {{ $tx->account->name }}@elseif($tx->counterpartyAccount) · → {{ $tx->counterpartyAccount->name }}@endif @endif
            </p>
            @if($tx->isPendingTransfer())
            <a href="{{ route('transfers.pending') }}" class="relative z-10 tap-x inline-block text-xs font-bold text-warn hover:underline">{{ $isIncoming ? '←' : '→' }} Por conciliar</a>
            @elseif($tx->category)
            <p class="text-xs text-[#878787] truncate">{{ $tx->category->name }}</p>
            @endif
        </div>

        {{-- Monto + saldo corrido --}}
        <div class="text-right flex-shrink-0 min-w-[80px]">
            <p class="text-sm font-bold tabular-nums" style="color: {{ $amountColor }}">
                {{ $cfg['sign'] }}${{ number_format((float)$tx->amount, 2) }}
            </p>
            @if(isset($runningBalances[$tx->id]))
            @php $rb = (float) $runningBalances[$tx->id]; @endphp
            <p class="text-xs tabular-nums mt-0.5 {{ $rb < 0 ? 'text-red-400' : 'text-[#878787]' }}">
                {{ $rb < 0 ? '−' : '' }}${{ number_format(abs($rb), 2) }}
            </p>
            @endif
        </div>

        {{-- Con mouse aparecen al pasar por la fila; en táctil (iPad incluido)
             siguen siempre visibles, ver .row-actions en app.css --}}
        <x-row-menu>
            @if($canDrag)
            {{-- Solo en táctil (ver .row-move en app.css): con mouse se arrastra --}}
            <button type="button" data-no-spinner="true" data-move="up" x-on:click="open = false"
               class="row-move items-center text-[#878787] hover:text-positive rounded-lg">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                <span class="row-action-label">Subir en el día</span>
            </button>
            <button type="button" data-no-spinner="true" data-move="down" x-on:click="open = false"
               class="row-move items-center text-[#878787] hover:text-positive rounded-lg">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                <span class="row-action-label">Bajar en el día</span>
            </button>
            @endif
            <button type="button" data-no-spinner="true"
               x-on:click="$dispatch('edit-tx', {{ $tx->id }})"
               class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-positive hover:bg-[#76a72b]/10 rounded-lg transition-colors" title="Editar">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                    <span class="row-action-label">Editar</span>
            </button>
            <form method="POST" action="{{ route('transactions.duplicate', $tx) }}">
                @csrf
                <input type="hidden" name="redirect_to" value="{{ route('accounts.show', $account, false) }}">
                <button type="submit"
                    class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-500/10 rounded-lg transition-colors" title="Duplicar">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span class="row-action-label">Duplicar</span>
                </button>
            </form>
            <form method="POST" action="{{ route('transactions.destroy', $tx) }}"
                  data-confirm="¿Eliminar este movimiento?" data-confirm-label="Eliminar">
                @csrf @method('DELETE')
                <input type="hidden" name="redirect_to" value="{{ route('accounts.show', $account, false) }}">
                <button type="submit"
                    class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-negative hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-colors" title="Eliminar">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span class="row-action-label">Eliminar</span>
                </button>
            </form>
        </x-row-menu>
    </div>
    @endforeach
    </div>
    @endforeach
</div>
</div>{{-- /x-show --}}
</div>{{-- /mes --}}
@endforeach

@push('scripts')
<script>
/** Mes plegable: recuerda en la pestaña cuáles abriste o cerraste */
function monthGroup(key, openByDefault) {
    const store = 'fp-open-months';
    const read  = function () { try { return JSON.parse(sessionStorage.getItem(store) || '{}'); } catch (e) { return {}; } };

    return {
        open: key in read() ? !!read()[key] : openByDefault,
        toggle() {
            this.open = !this.open;
            const all = read();
            all[key] = this.open;
            try { sessionStorage.setItem(store, JSON.stringify(all)); } catch (e) {}
        },
    };
}

document.addEventListener('DOMContentLoaded', function () {
    try {
        const y = sessionStorage.getItem('fp-scroll');
        if (y !== null) { sessionStorage.removeItem('fp-scroll'); window.scrollTo(0, Number(y)); }
    } catch (e) {}

    const token  = document.querySelector('meta[name="csrf-token"]')?.content;
    const groups = Array.from(document.querySelectorAll('[data-day-group]'))
        .filter(function (g) { return g.querySelectorAll('[data-tx-row]').length > 1; });

    const rowsOf = function (group) { return Array.from(group.querySelectorAll('[data-tx-row]')); };

    // Subir / Bajar no se ofrecen en los extremos del día
    const refreshEdges = function (group) {
        const rows = rowsOf(group);
        rows.forEach(function (row, i) {
            row.querySelector('[data-move="up"]')?.toggleAttribute('data-edge', i === 0);
            row.querySelector('[data-move="down"]')?.toggleAttribute('data-edge', i === rows.length - 1);
        });
    };

    // El saldo corrido depende del orden: se guarda y se recarga una sola vez,
    // aunque se hayan movido varios renglones seguidos, volviendo a la misma altura
    const dirty = new Set();
    let timer = null;

    const persist = function (group, wait) {
        dirty.add(group);
        clearTimeout(timer);
        timer = setTimeout(function () {
            Promise.all(Array.from(dirty).map(function (g) {
                return fetch('{{ route('transactions.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ ids: rowsOf(g).map(function (r) { return Number(r.dataset.id); }) }),
                });
            })).then(function (res) {
                if (res.some(function (r) { return !r.ok; })) {
                    console.error('[fp] no se pudo guardar el orden');
                    return;
                }
                try { sessionStorage.setItem('fp-scroll', String(window.scrollY)); } catch (e) {}
                window.location.reload();
            });
        }, wait);
    };

    groups.forEach(function (group) {
        refreshEdges(group);

        if (!window.Sortable) return;

        window.Sortable.create(group, {
            handle: '[data-drag-handle]',
            draggable: '[data-tx-row]',
            animation: 150,
            // Con el dedo el renglón se levanta (copia con sombra sobre la página) y
            // en su lugar queda un hueco verde que marca dónde va a caer
            forceFallback: true,
            fallbackOnBody: true,
            fallbackClass: 'tx-drag',
            ghostClass: 'tx-ghost',
            fallbackTolerance: 3,
            // El grupo acota el arrastre al mismo día: no hay destino fuera de él
            onStart: function () { try { navigator.vibrate && navigator.vibrate(8); } catch (e) {} },
            onEnd: function (evt) {
                if (evt.oldIndex === evt.newIndex) return;
                refreshEdges(group);
                persist(group, 0);
            },
        });
    });

    // Subir / Bajar desde el menú «⋯» (táctil): el renglón se mueve y se guarda enseguida
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-move]');
        if (!btn) return;

        const row   = btn.closest('[data-tx-row]');
        const group = row?.closest('[data-day-group]');
        if (!group) return;

        const other = btn.dataset.move === 'up' ? row.previousElementSibling : row.nextElementSibling;
        if (!other || !other.matches('[data-tx-row]')) return;

        btn.dataset.move === 'up' ? group.insertBefore(row, other) : group.insertBefore(other, row);
        refreshEdges(group);
        persist(group, 700);
    });
});
</script>
@endpush

@endif
</x-app-layout>
