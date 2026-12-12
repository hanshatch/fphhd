<x-app-layout title="Movimientos">

@php
$typeConfig = [
    'income'   => ['sign' => '+', 'color' => 'var(--fp-positive)', 'label' => 'Ingreso'],
    'interest' => ['sign' => '+', 'color' => 'var(--fp-positive)', 'label' => 'Interés'],
    'expense'  => ['sign' => '-', 'color' => 'var(--fp-negative)', 'label' => 'Egreso'],
    'fee'      => ['sign' => '-', 'color' => 'var(--fp-negative)', 'label' => 'Comisión'],
    'transfer' => ['sign' => '',  'color' => '#878787', 'label' => 'Transferencia'],
];

$now = now();
@endphp

{{-- ── Header ──────────────────────────────────────────────────── --}}
<x-page-header title="Movimientos"
    action-route="{{ route('transactions.create') }}"
    action-label="Nuevo" />

{{-- ── Búsqueda + filtros ───────────────────────────────────────── --}}
@php
    $typeChips = ['' => 'Todos', 'expense' => 'Egresos', 'income' => 'Ingresos', 'transfer' => 'Transferencias', 'interest' => 'Intereses', 'fee' => 'Comisiones'];
    $periods   = ['90d' => 'Últimos 90 días', 'month' => 'Este mes', 'last_month' => 'Mes pasado', 'year' => 'Este año', 'all' => 'Todo el historial', 'custom' => 'Fechas…'];
    $field     = 'w-full min-h-[44px] rounded-xl border bg-white dark:bg-white/5 px-3 text-sm text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b] transition';
    $on        = 'border-[#76a72b] bg-[#76a72b]/5 font-semibold';
    $off       = 'border-[#ababab]/40';
@endphp
<form method="GET" class="mb-1" x-data="{ period: '{{ $period }}' }">

    {{-- Búsqueda: Enter (o «Buscar» del teclado) la aplica junto con lo demás --}}
    <div class="relative mb-3">
        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-[#878787]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input type="search" name="search" value="{{ request('search') }}" enterkeyhint="search" autocomplete="off"
               aria-label="Buscar movimiento" placeholder="Buscar movimiento…"
               class="w-full min-h-[48px] rounded-xl border {{ request()->filled('search') ? $on : $off }} bg-white dark:bg-white/5 pl-10 pr-11 text-sm text-[#373737] dark:text-white placeholder-[#ababab] focus:outline-none focus:ring-2 focus:ring-[#76a72b] transition [&::-webkit-search-cancel-button]:hidden">
        @if(request()->filled('search'))
        <a href="{{ request()->fullUrlWithoutQuery(['search']) }}" aria-label="Borrar búsqueda"
           class="absolute right-0 top-0 w-12 h-12 flex items-center justify-center text-[#878787] hover:text-[#373737] dark:hover:text-white">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
        </a>
        @endif
    </div>

    {{-- Tipo: se aplica con un toque, sin botón «Filtrar»; la búsqueda y lo demás se conservan --}}
    <div class="-mx-4 px-4 lg:mx-0 lg:px-0 flex gap-2 overflow-x-auto scroll-px-4 pb-1 mb-2 snap-x [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="Tipo de movimiento">
        @foreach($typeChips as $value => $label)
        @php $isOn = (string) request('type', '') === (string) $value; @endphp
        <button type="submit" name="type" value="{{ $value }}" data-no-spinner="true" aria-pressed="{{ $isOn ? 'true' : 'false' }}"
                class="snap-start flex-shrink-0 min-h-[44px] px-4 rounded-full text-sm font-semibold border transition-colors
                       {{ $isOn ? 'bg-[#76a72b] border-[#76a72b] text-white' : 'bg-white dark:bg-white/5 border-[#ababab]/40 text-[#373737] dark:text-white hover:border-[#76a72b]' }}">{{ $label }}</button>
        @endforeach
    </div>

    {{-- Cuenta y periodo: selectores nativos del teléfono, se aplican al elegir --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2">
        <select name="account_id" aria-label="Cuenta" onchange="this.form.submit()"
                class="{{ $field }} {{ request()->filled('account_id') ? $on : $off }}">
            <option value="">Cuenta: todas</option>
            @foreach($accounts as $a)
            <option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->name }}</option>
            @endforeach
        </select>

        <select name="period" aria-label="Periodo" x-model="period" x-on:change="if (period !== 'custom') $el.form.submit()"
                class="{{ $field }} {{ $period !== '90d' ? $on : $off }}">
            @foreach($periods as $value => $label)
            <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    {{-- Fechas propias: solo si eligió «Fechas…»; sin esto no se mandan --}}
    <div x-show="period === 'custom'" x-cloak class="mt-2 grid grid-cols-2 gap-2 items-end lg:grid-cols-[1fr_1fr_auto]">
        <label class="block">
            <span class="block mb-1 text-xs font-semibold text-[#878787]">Desde</span>
            <input type="date" name="from" value="{{ request('from') }}" :disabled="period !== 'custom'" class="{{ $field }} {{ $off }}">
        </label>
        <label class="block">
            <span class="block mb-1 text-xs font-semibold text-[#878787]">Hasta</span>
            <input type="date" name="to" value="{{ request('to') }}" :disabled="period !== 'custom'" class="{{ $field }} {{ $off }}">
        </label>
        <x-btn type="submit" class="col-span-2 lg:col-span-1 min-h-[44px] text-sm">Aplicar fechas</x-btn>
    </div>

    {{-- Filtro que llega desde Reportes (categoría o fuente) --}}
    @foreach(['category_id' => $filterCategory ?? null, 'source_id' => $filterSource ?? null] as $key => $label)
    @if($label)
    <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
    <div class="inline-flex items-center gap-1 mt-2 mr-2 pl-3 pr-1 min-h-[44px] rounded-full bg-[#76a72b]/10 text-sm font-semibold text-[#4a7018] dark:text-positive">
        {{ $key === 'category_id' ? 'Categoría' : 'Fuente' }}: {{ $label }}
        <a href="{{ request()->fullUrlWithoutQuery([$key]) }}" aria-label="Quitar filtro de {{ $key === 'category_id' ? 'categoría' : 'fuente' }}"
           class="w-11 h-11 flex items-center justify-center rounded-full hover:bg-[#76a72b]/15 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
        </a>
    </div>
    @endif
    @endforeach

    {{-- Qué se está viendo: cuántos, de cuánto, y cómo quitar los filtros --}}
    <div class="mt-3 flex items-center justify-between gap-3 min-h-[44px]">
        <p class="min-w-0 text-xs text-[#878787] tabular-nums">
            <span class="font-semibold text-[#373737] dark:text-white">{{ $summary['count'] }} {{ $summary['count'] === 1 ? 'movimiento' : 'movimientos' }}</span>
            @if(bccomp($summary['income'], '0', 2) > 0)
            · <span class="text-positive font-semibold">+{{ format_currency($summary['income']) }}</span>
            @endif
            @if(bccomp($summary['expense'], '0', 2) > 0)
            · <span class="text-negative font-semibold">−{{ format_currency($summary['expense']) }}</span>
            @endif
        </p>
        @if($hasFilter)
        <a href="{{ route('transactions.index') }}"
           class="flex-shrink-0 min-h-[44px] flex items-center text-sm font-semibold text-positive hover:underline">
            Limpiar{{ $activeFilters > 1 ? ' (' . $activeFilters . ')' : '' }}
        </a>
        @endif
    </div>
</form>

{{-- ── Lista agrupada por mes ───────────────────────────────────── --}}
@if($grouped->isEmpty())
<x-card class="text-center py-16">
    <svg class="mx-auto w-12 h-12 text-[#878787] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
    </svg>
    @if($hasFilter)
    <p class="text-[#878787] font-medium">Nada coincide con estos filtros</p>
    <p class="text-[#878787] text-sm mt-1">Prueba con otro periodo o quita alguno</p>
    <x-btn href="{{ route('transactions.index') }}" variant="secondary" class="mt-4">Limpiar filtros</x-btn>
    @else
    <p class="text-[#878787] font-medium">Sin movimientos</p>
    <p class="text-[#878787] text-sm mt-1">Registra tu primer ingreso, egreso o transferencia</p>
    <x-btn href="{{ route('transactions.create') }}" class="mt-4">Registrar movimiento</x-btn>
    @endif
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

    // Totales del mes
    $inSum  = $txs->whereIn('type', ['income','interest'])->sum(fn($t) => (float)$t->amount);
    $outSum = $txs->whereIn('type', ['expense','fee'])->sum(fn($t) => (float)$t->amount);
@endphp

{{-- Header de mes --}}
<div class="flex items-center justify-between mb-2 mt-5 first:mt-0">
    <h2 class="text-xs font-bold text-[#878787] uppercase tracking-wider">{{ $monthLabel }}</h2>
    <div class="flex items-center gap-3 text-xs font-semibold">
        @if($inSum > 0)
        <span class="text-positive tabular-nums">+${{ number_format($inSum, 2) }}</span>
        @endif
        @if($outSum > 0)
        <span class="text-negative tabular-nums">-${{ number_format($outSum, 2) }}</span>
        @endif
    </div>
</div>

{{-- Tarjeta del grupo --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl overflow-hidden border border-[#ababab]/15 shadow-sm mb-1">
    @foreach($txs as $i => $tx)
    @php
        $cfg = $typeConfig[$tx->type] ?? $typeConfig['expense'];
        // Ícono de categoría
        if ($tx->category) {
            $iconBg    = $tx->category->color;
            $iconLabel = mb_strtoupper(mb_substr($tx->category->name, 0, 1));
        } else {
            $iconBg    = $cfg['color'];
            $iconLabel = $tx->type === 'transfer' ? '⇄' : $cfg['sign'];
        }
    @endphp
    <div class="relative flex items-center gap-3 px-4 py-3 {{ !$loop->last ? 'border-b border-[#ababab]/10' : '' }} hover:bg-[#f9f9f9] dark:hover:bg-white/5 transition-colors group">

        {{-- Toda la fila abre la edición; las acciones quedan por encima (z-10) --}}
        <a href="{{ route('transactions.edit', $tx) }}" class="absolute inset-0" aria-label="Editar {{ $tx->description ?: $cfg['label'] }}"></a>

        {{-- Ícono de categoría --}}
        <div class="w-10 h-10 rounded-[10px] flex items-center justify-center flex-shrink-0 text-white font-bold text-sm select-none"
             style="background-color: {{ $iconBg }}">
            @if($tx->category)
                <x-category-icon :name="$tx->category->icon" class="w-5 h-5" />
            @else
                {{ $iconLabel }}
            @endif
        </div>

        {{-- Descripción + meta --}}
        <div class="flex-1 min-w-0">
            <p class="text-sm font-semibold text-[#373737] dark:text-white truncate" title="{{ $tx->description ?: $cfg['label'] }}">
                {{ $tx->description ?: $cfg['label'] }}
            </p>
            <p class="mt-0.5 text-xs text-[#878787] truncate">
                {{ $tx->date->translatedFormat('d M') }} · {{ $tx->account->name }}@if(! $tx->isPendingTransfer() && $tx->counterpartyAccount) → {{ $tx->counterpartyAccount->name }}@endif
            </p>
            @if($tx->isPendingTransfer())
            <a href="{{ route('transfers.pending') }}" class="relative z-10 tap-x inline-block text-xs font-bold text-warn hover:underline">{{ $tx->transfer_pending === 'in' ? '←' : '→' }} Por conciliar</a>
            @elseif($tx->category)
            <p class="text-xs text-[#878787] truncate">{{ $tx->category->name }}</p>
            @endif
        </div>

        {{-- Monto --}}
        <div class="text-right flex-shrink-0">
            <p class="text-sm font-bold tabular-nums"
               style="color: {{ $cfg['color'] }}">
                {{ $cfg['sign'] }}${{ number_format((float)$tx->amount, 2) }}
            </p>
        </div>

        {{-- Acciones: con mouse aparecen al pasar por la fila (ver .row-actions) --}}
        <x-row-menu>
            {{-- Editar --}}
            <a href="{{ route('transactions.edit', $tx) }}"
               class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-positive hover:bg-[#76a72b]/10 rounded-lg transition-colors"
               title="Editar">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                    <span class="row-action-label">Editar</span>
            </a>
            {{-- Duplicar --}}
            <form method="POST" action="{{ route('transactions.duplicate', $tx) }}">
                @csrf
                <button type="submit"
                    class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-500/10 rounded-lg transition-colors"
                    title="Duplicar">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                    </svg>
                    <span class="row-action-label">Duplicar</span>
                </button>
            </form>
            {{-- Eliminar --}}
            <form method="POST" action="{{ route('transactions.destroy', $tx) }}"
                  data-confirm="¿Eliminar este movimiento?" data-confirm-label="Eliminar">
                @csrf @method('DELETE')
                <button type="submit"
                    class="w-7 h-7 flex items-center justify-center text-[#878787] hover:text-negative hover:bg-red-50 dark:hover:bg-red-500/10 rounded-lg transition-colors"
                    title="Eliminar">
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

@if($period === '90d')
<p class="text-center text-xs text-[#878787] mt-6">
    Mostrando los últimos 90 días ·
    <a href="{{ request()->fullUrlWithQuery(['period' => 'all']) }}" class="inline-flex items-center min-h-[44px] text-positive font-semibold hover:underline">Ver todo el historial</a>
</p>
@endif

@endif

</x-app-layout>
