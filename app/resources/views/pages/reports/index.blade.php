<x-app-layout title="Reportes">

<x-page-header title="Reportes" />

{{-- ── Tabs de tipo de reporte ──────────────────────────────────── --}}
<div class="flex gap-1 mb-5 bg-white dark:bg-[#2a2a2a] rounded-xl p-1 border border-[#ababab]/15 shadow-sm">
    @foreach(['annual' => ['Anual', 'M3 3v18h18'], 'categories' => ['Categorías', 'M7 7h.01M7 3H5a2 2 0 00-2 2v2a2 2 0 00.586 1.414l9 9A2 2 0 0014 19l5-5a2 2 0 000-2.828l-9-9A2 2 0 007 3z'], 'sources' => ['Fuentes', 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6'], 'yields' => ['Rendimientos', 'M9 8h6m-5 4h4m-6.5 8L12 18l4.5 2V6a2 2 0 00-2-2h-5a2 2 0 00-2 2v14zM9 8l6 8']] as $key => [$label, $iconPath])
    <a href="?type={{ $key }}&year={{ $year }}&month={{ $month }}@if($accountId)&account_id={{ $accountId }}@endif"
       class="flex-1 min-w-0 flex items-center justify-center gap-1.5 px-1 min-h-[44px] rounded-lg text-xs font-bold transition-colors duration-150
           {{ $type === $key ? 'bg-[#76a72b] text-white shadow-sm' : 'text-[#878787] hover:text-[#373737] hover:bg-[#efeded]' }}">
        <svg class="hidden sm:block w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $iconPath }}"/>
        </svg>
        {{ $label }}
    </a>
    @endforeach
</div>

{{-- ── Periodo y cuenta (rendimientos no usa filtros) ───────────── --}}
@if($type !== 'yields')
@php
    $isYear = $type === 'annual';
    if ($isYear) {
        $prevKey   = $year - 1;
        $nextKey   = $year + 1;
        $canNext   = $year < now()->year;
        $navLabel  = (string) $year;
    } else {
        $m         = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfMonth();
        $prevKey   = $m->copy()->subMonth()->format('Y-m');
        $nextKey   = $m->copy()->addMonth()->format('Y-m');
        $canNext   = $m->lt(now()->startOfMonth());
        $navLabel  = ucfirst($m->translatedFormat('F Y'));
    }
    $navUrl = fn ($key) => route('reports.index', array_filter([
        'type' => $type, ($isYear ? 'year' : 'month') => $key, 'account_id' => $accountId,
    ]));
    $arrow = 'w-11 h-11 flex items-center justify-center rounded-full text-[#878787] transition-colors';
@endphp
<form method="GET" class="mb-5 space-y-2">
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="hidden" name="{{ $isYear ? 'year' : 'month' }}" value="{{ $isYear ? $year : $month }}">

    {{-- Anterior / siguiente en vez de un selector: recorrer meses es lo más común --}}
    <div class="flex items-center justify-between bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm px-1.5 py-1">
        <a href="{{ $navUrl($prevKey) }}" aria-label="{{ $isYear ? 'Año anterior' : 'Mes anterior' }}" class="{{ $arrow }} hover:bg-[#efeded] dark:hover:bg-white/10 hover:text-[#373737]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <p class="text-base font-bold text-[#373737] dark:text-white" aria-live="polite">{{ $navLabel }}</p>
        @if($canNext)
        <a href="{{ $navUrl($nextKey) }}" aria-label="{{ $isYear ? 'Año siguiente' : 'Mes siguiente' }}" class="{{ $arrow }} hover:bg-[#efeded] dark:hover:bg-white/10 hover:text-[#373737]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
        </a>
        @else
        <span aria-hidden="true" class="{{ $arrow }} opacity-30">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
        </span>
        @endif
    </div>

    <select name="account_id" aria-label="Cuenta" onchange="this.form.submit()"
        class="w-full min-h-[48px] rounded-xl border {{ $accountId ? 'border-[#76a72b] bg-[#76a72b]/5 font-semibold' : 'border-[#ababab]/40' }} bg-white dark:bg-white/5 px-3 text-sm text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
        <option value="">Todas las cuentas</option>
        @foreach($accounts as $a)
        <option value="{{ $a->id }}" {{ $accountId == $a->id ? 'selected' : '' }}>{{ $a->displayLabel() }}</option>
        @endforeach
    </select>
</form>
@endif

{{-- ════════════════════════════════════════════════════════════════
     REPORTE ANUAL
     ════════════════════════════════════════════════════════════════ --}}
@if($type === 'annual')

{{-- Resumen del año --}}
<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Ingresos {{ $year }}</p>
        <p class="text-base sm:text-lg font-bold text-positive tabular-nums">${{ number_format($totalIncome, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Egresos {{ $year }}</p>
        <p class="text-base sm:text-lg font-bold text-negative tabular-nums">${{ number_format($totalExpense, 2) }}</p>
    </div>
    <div class="col-span-2 sm:col-span-1 rounded-xl p-4 text-center {{ $netBalance >= 0 ? 'bg-[#76a72b]/10 border border-[#76a72b]/20' : 'bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20' }}">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Balance</p>
        <p class="text-lg font-bold tabular-nums {{ $netBalance >= 0 ? 'text-positive' : 'text-negative' }}">
            {{ $netBalance >= 0 ? '+' : '−' }}${{ number_format(abs($netBalance), 2) }}
        </p>
    </div>
</div>

{{-- Gráfica de barras --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm p-4 mb-5">
    <h3 class="text-sm font-bold text-[#373737] dark:text-white mb-4">Ingresos vs Egresos por mes</h3>
    <div class="relative" style="height:240px">
        <canvas id="annualChart" role="img" aria-label="Ingresos y egresos por mes de {{ $year }}; el detalle está en la tabla de abajo"></canvas>
    </div>
</div>

{{-- Tabla mensual --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-[#ababab]/10">
                <th class="px-4 py-3 text-left text-[11px] font-bold text-[#878787] uppercase tracking-wider">Mes</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">Ingresos</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">Egresos</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider hidden sm:table-cell">Neto</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider hidden sm:table-cell">Acumulado</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#ababab]/10">
            @foreach($rows as $row)
            @php
                $hasData  = $row['income'] > 0 || $row['expense'] > 0;
                $monthUrl = route('reports.index', array_filter([
                    'type' => 'categories', 'month' => sprintf('%04d-%02d', $year, $loop->iteration), 'account_id' => $accountId,
                ]));
            @endphp
            {{-- En móvil los meses sin movimientos no se listan; tocar un mes abre sus categorías --}}
            <tr class="{{ $hasData ? 'cursor-pointer' : 'opacity-40 hidden sm:table-row' }} hover:bg-[#fafafa] dark:hover:bg-white/5 transition-colors"
                @if($hasData) onclick="window.location='{{ $monthUrl }}'" @endif>
                <td class="px-4 py-3 font-medium text-[#373737] dark:text-white">
                    @if($hasData)
                    <a href="{{ $monthUrl }}" class="capitalize hover:text-positive" aria-label="Ver categorías de {{ $row['label'] }}">{{ $row['label'] }}</a>
                    @else
                    <span class="capitalize">{{ $row['label'] }}</span>
                    @endif
                    @if($row['net'] != 0)
                    {{-- En móvil el neto va bajo el mes: cuatro columnas de montos no caben en 375px --}}
                    <span class="sm:hidden block text-xs font-semibold tabular-nums {{ $row['net'] >= 0 ? 'text-positive' : 'text-negative' }}">{{ $row['net'] > 0 ? '+' : '−' }}${{ number_format(abs($row['net']), 2) }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right tabular-nums text-positive font-semibold">
                    {{ $row['income'] > 0 ? '+$'.number_format($row['income'], 2) : '—' }}
                </td>
                <td class="px-4 py-3 text-right tabular-nums text-negative font-semibold">
                    {{ $row['expense'] > 0 ? '-$'.number_format($row['expense'], 2) : '—' }}
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-bold hidden sm:table-cell {{ $row['net'] >= 0 ? 'text-positive' : 'text-negative' }}">
                    {{ $row['net'] != 0 ? ($row['net'] > 0 ? '+' : '−').'$'.number_format(abs($row['net']), 2) : '—' }}
                </td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787] hidden sm:table-cell">
                    {{ $row['cumulative'] < 0 ? '−' : '' }}${{ number_format(abs($row['cumulative']), 2) }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <p class="sm:hidden px-4 py-3 text-xs text-[#878787] border-t border-[#ababab]/10">Solo los meses con movimientos · toca uno para ver sus categorías.</p>
</div>

{{-- ════════════════════════════════════════════════════════════════
     REPORTE POR CATEGORÍA
     ════════════════════════════════════════════════════════════════ --}}
@elseif($type === 'categories')

@php $monthCarbon = \Illuminate\Support\Carbon::createFromFormat('Y-m', $month); @endphp

<div class="grid grid-cols-2 gap-3 mb-5">
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Egresos {{ $monthCarbon->translatedFormat('M Y') }}</p>
        <p class="text-xl font-bold text-negative tabular-nums">${{ number_format($totalExpense, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Ingresos {{ $monthCarbon->translatedFormat('M Y') }}</p>
        <p class="text-xl font-bold text-positive tabular-nums">${{ number_format($totalIncome, 2) }}</p>
    </div>
</div>

@if($byCategory->isEmpty())
<x-card class="text-center py-12">
    <p class="text-[#878787] text-sm">Sin egresos registrados en {{ $monthCarbon->translatedFormat('F Y') }}</p>
</x-card>
@else

{{-- Gráfica doughnut --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm p-4 mb-5">
    <h3 class="text-sm font-bold text-[#373737] dark:text-white mb-4">Distribución de egresos</h3>
    <div class="flex flex-col sm:flex-row items-center gap-4">
        <div class="relative w-48 h-48 flex-shrink-0">
            <canvas id="catChart" role="img" aria-label="Distribución de egresos por categoría; el detalle está en la lista de abajo"></canvas>
        </div>
        @if($byCategory->count() > 8)
        <p class="sm:hidden flex items-center gap-2 text-xs text-[#878787]">
            <span class="w-2.5 h-2.5 rounded-full bg-[#ababab] flex-shrink-0"></span>
            Gris: las otras {{ $byCategory->count() - 7 }} categorías
        </p>
        @endif
        <div class="hidden sm:block flex-1 space-y-1.5 w-full">
            @foreach($byCategory->take(8) as $cat)
            @php $pct = $totalExpense > 0 ? ($cat['total'] / $totalExpense * 100) : 0; @endphp
            <div>
                <div class="flex items-center justify-between mb-0.5">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: {{ $cat['color'] }}"></div>
                        <span class="text-xs font-semibold text-[#373737] dark:text-white truncate max-w-[120px]">{{ $cat['name'] }}</span>
                    </div>
                    <span class="text-xs font-bold tabular-nums text-[#373737] dark:text-white ml-2">${{ number_format($cat['total'], 2) }}</span>
                </div>
                <div class="h-1.5 bg-[#efeded] dark:bg-white/10 rounded-full overflow-hidden">
                    <div class="h-full rounded-full" style="width:{{ number_format($pct, 1) }}%;background-color:{{ $cat['color'] }}"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Categorías --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm overflow-hidden">

    {{-- Móvil: una lista tocable (abre los movimientos de esa categoría en el mes).
         Se ven las 8 mayores; el resto, con «Ver más», para no armar una página interminable --}}
    <div class="sm:hidden" x-data="{ all: false }">
    <ul class="divide-y divide-[#ababab]/10">
        @foreach($byCategory as $cat)
        @php
            $pct   = $totalExpense > 0 ? ($cat['total'] / $totalExpense * 100) : 0;
            $drill = route('transactions.index', array_filter([
                'category_id' => $cat['id'] ?? 'none', 'type' => 'expense', 'account_id' => $accountId,
                'from' => $monthCarbon->copy()->startOfMonth()->toDateString(),
                'to'   => $monthCarbon->copy()->endOfMonth()->toDateString(),
            ]));
        @endphp
        <li @if($loop->index >= 8) x-show="all" x-cloak @endif>
            <a href="{{ $drill }}" class="flex items-center gap-3 px-4 py-3 min-h-[60px] active:bg-[#efeded] dark:active:bg-white/5">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center text-white flex-shrink-0" style="background-color:{{ $cat['color'] }}">
                    <x-category-icon :name="$cat['icon'] ?? 'tag'" class="w-4 h-4" />
                </span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-baseline justify-between gap-3">
                        <span class="text-sm font-semibold text-[#373737] dark:text-white truncate">{{ $cat['name'] }}</span>
                        <span class="text-sm font-bold tabular-nums text-negative flex-shrink-0">−${{ number_format($cat['total'], 2) }}</span>
                    </span>
                    <span class="mt-1.5 flex items-center gap-2">
                        <span class="flex-1 h-1.5 bg-[#efeded] dark:bg-white/10 rounded-full overflow-hidden">
                            <span class="block h-full rounded-full" style="width:{{ number_format($pct, 1) }}%;background-color:{{ $cat['color'] }}"></span>
                        </span>
                        <span class="text-xs tabular-nums text-[#878787] w-24 text-right flex-shrink-0">{{ number_format($pct, 1) }}% · {{ $cat['count'] }} {{ $cat['count'] === 1 ? 'mov.' : 'movs.' }}</span>
                    </span>
                </span>
            </a>
        </li>
        @endforeach
    </ul>
    @if($byCategory->count() > 8)
    <button type="button" data-no-spinner="true" x-on:click="all = ! all"
            class="w-full min-h-[52px] border-t border-[#ababab]/10 text-sm font-semibold text-positive hover:bg-[#efeded] dark:hover:bg-white/5 transition-colors">
        <span x-text="all ? 'Ver menos' : 'Ver las {{ $byCategory->count() - 8 }} restantes'"></span>
    </button>
    @endif
    </div>

    <table class="hidden sm:table w-full text-sm">
        <thead>
            <tr class="border-b border-[#ababab]/10">
                <th class="px-4 py-3 text-left text-[11px] font-bold text-[#878787] uppercase tracking-wider">Categoría</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">Total</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">%</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider hidden sm:table-cell">Movs.</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#ababab]/10">
            @foreach($byCategory as $cat)
            @php
                $pct = $totalExpense > 0 ? ($cat['total'] / $totalExpense * 100) : 0;
                // Clic en la fila: movimientos de esa categoría en el mes
                $drill = route('transactions.index', array_filter([
                    'category_id' => $cat['id'] ?? 'none', 'type' => 'expense', 'account_id' => $accountId,
                    'from' => $monthCarbon->copy()->startOfMonth()->toDateString(),
                    'to'   => $monthCarbon->copy()->endOfMonth()->toDateString(),
                ]));
            @endphp
            <tr class="hover:bg-[#fafafa] dark:hover:bg-white/5 transition-colors cursor-pointer" onclick="window.location='{{ $drill }}'">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg flex items-center justify-center text-white flex-shrink-0"
                             style="background-color:{{ $cat['color'] }}">
                            <x-category-icon :name="$cat['icon'] ?? 'tag'" class="w-3.5 h-3.5" />
                        </div>
                        <a href="{{ $drill }}" class="font-semibold text-[#373737] dark:text-white hover:text-positive transition-colors">{{ $cat['name'] }}</a>
                    </div>
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-bold text-negative">-${{ number_format($cat['total'], 2) }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787]">{{ number_format($pct, 1) }}%</td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787] hidden sm:table-cell">{{ $cat['count'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@endif

{{-- ════════════════════════════════════════════════════════════════
     REPORTE DE RENDIMIENTOS (sofipos / cajas de ahorro)
     ════════════════════════════════════════════════════════════════ --}}
@elseif($type === 'yields')

{{-- Resumen --}}
<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-5">
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Últimos {{ $yieldMonths }} meses</p>
        <p class="text-base sm:text-lg font-bold text-positive tabular-nums">${{ number_format($yieldTotal, 2) }}</p>
    </div>
    <div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1 capitalize">{{ $prevMonthName }}</p>
        <p class="text-base sm:text-lg font-bold text-positive tabular-nums">${{ number_format($yieldPrevTotal, 2) }}</p>
    </div>
    <div class="col-span-2 sm:col-span-1 bg-[#76a72b]/10 border border-[#76a72b]/20 rounded-xl p-4 text-center">
        <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Promedio mensual</p>
        <p class="text-base sm:text-lg font-bold text-positive tabular-nums">${{ number_format($yieldAvgMonth, 2) }}</p>
    </div>
</div>

@if($yieldRows->isEmpty())
<x-card class="text-center py-12">
    <p class="text-[#878787] text-sm">No hay cuentas de ahorro o inversión activas.</p>
    <a href="{{ route('accounts.create') }}" class="mt-3 inline-block text-[#4a7018] dark:text-positive text-sm hover:underline">Crear cuenta de ahorro →</a>
</x-card>
@else

{{-- Pendientes de captura --}}
@php $yieldPendings = $yieldRows->where('pending', true); @endphp
@if($yieldPendings->isNotEmpty())
<div class="mb-5 p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20">
    <p class="text-xs font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider mb-1.5">Falta capturar rendimiento</p>
    <div class="flex flex-wrap gap-x-4 gap-y-1">
        @foreach($yieldPendings as $row)
        <a href="{{ route('transactions.create') }}" class="text-sm text-amber-700 dark:text-amber-300 hover:underline">
            {{ $row['account']->displayLabel() }}
            <span class="text-xs text-warn">({{ $row['last_capture'] ? 'último: '.$row['last_capture']->translatedFormat('j M Y') : 'sin capturas' }})</span>
        </a>
        @endforeach
    </div>
</div>
@endif

{{-- Gráfica de rendimiento mensual por cuenta --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm p-4 mb-5">
    <h3 class="text-sm font-bold text-[#373737] dark:text-white mb-4">Rendimiento mensual por cuenta</h3>
    <div class="relative" style="height:240px">
        <canvas id="yieldsChart" role="img" aria-label="Rendimiento mensual por cuenta; el detalle está en la tabla de abajo"></canvas>
    </div>
</div>

{{-- Comparativa por cuenta --}}
@php
    // Tasa y tope son informativos: no se derivan cálculos de ellos
    $yieldView = $yieldRows->map(function ($row) {
        $nominal   = (float) ($row['apr_nominal'] ?? 0);
        $effective = $row['apr_effective'] !== null ? (float) $row['apr_effective'] : null;

        return $row + [
            'nominal'      => $nominal,
            'cap'          => $row['apr_cap'] !== null ? (float) $row['apr_cap'] : null,
            'effective'    => $effective,
            // Sin capturas el efectivo es 0: eso no es «rendir menos», es no tener datos
            'below'        => $nominal > 0 && $effective !== null && $effective > 0 && $effective < $nominal - 0.5,
        ];
    });
@endphp
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm overflow-hidden mb-5">

    {{-- Móvil: una tarjeta por cuenta (seis columnas no caben en 375px) --}}
    <ul class="sm:hidden divide-y divide-[#ababab]/10">
        @foreach($yieldView as $row)
        <li class="p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: {{ $row['color'] }}"></span>
                        <span class="font-semibold text-[#373737] dark:text-white truncate">{{ $row['label'] }}</span>
                    </div>
                    <p class="mt-1 text-xs text-[#878787]">
                        @if($row['pending'])
                        <span class="font-semibold text-warn">Falta capturar</span> ·
                        @endif
                        {{ $row['last_capture'] ? 'Última captura ' . $row['last_capture']->translatedFormat('j M Y') : 'Sin capturas' }}
                    </p>
                </div>
                <div class="text-right flex-shrink-0">
                    <p class="text-lg font-bold tabular-nums {{ $row['interest_sum'] > 0 ? 'text-positive' : 'text-[#ababab]' }}">
                        {{ $row['interest_sum'] > 0 ? '+$' . number_format($row['interest_sum'], 2) : '—' }}
                    </p>
                    <p class="text-xs text-[#878787]">{{ $yieldMonths }} meses</p>
                </div>
            </div>

            <dl class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-[#efeded]/60 dark:bg-white/5 p-3">
                <div class="min-w-0">
                    <dt class="text-[11px] text-[#878787] capitalize truncate">{{ $prevMonthName }}</dt>
                    <dd class="text-sm font-semibold tabular-nums {{ $row['interest_prev'] > 0 ? 'text-positive' : 'text-[#ababab]' }}">
                        {{ $row['interest_prev'] > 0 ? '+$' . number_format($row['interest_prev'], 2) : '—' }}
                    </dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-[11px] text-[#878787]">APR nominal</dt>
                    <dd class="text-sm font-semibold tabular-nums text-[#373737] dark:text-white">
                        {{ $row['nominal'] > 0 ? number_format($row['nominal'], 2) . '%' : '—' }}
                    </dd>
                    @if($row['nominal'] > 0 && $row['cap'])
                    <dd class="text-[11px] text-[#878787] tabular-nums truncate">hasta ${{ number_format($row['cap'], 0) }}</dd>
                    @endif
                </div>
                <div class="min-w-0">
                    <dt class="text-[11px] text-[#878787]">APR efectivo</dt>
                    <dd class="text-sm font-bold tabular-nums {{ $row['below'] ? 'text-warn' : 'text-[#373737] dark:text-white' }}">
                        {{ $row['effective'] !== null && $row['effective'] > 0 ? number_format($row['effective'], 2) . '%' : '—' }}
                    </dd>
                    @if($row['below'])
                    <dd class="text-[11px] text-warn">bajo el nominal</dd>
                    @endif
                </div>
            </dl>
        </li>
        @endforeach
    </ul>

    <div class="hidden sm:block overflow-x-auto">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-[#ababab]/10">
                <th class="px-4 py-3 text-left text-[11px] font-bold text-[#878787] uppercase tracking-wider">Cuenta</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider capitalize">{{ $prevMonthName }}</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">{{ $yieldMonths }} meses</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">APR nominal</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">APR efectivo</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider hidden sm:table-cell">Última captura</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#ababab]/10">
            @foreach($yieldRows as $row)
            @php
                $nominal = (float) ($row['apr_nominal'] ?? 0);
                // Tasa y tope son informativos: no se derivan cálculos de ellos
                $cap       = $row['apr_cap'] !== null ? (float) $row['apr_cap'] : null;
                $effective = $row['apr_effective'] !== null ? (float) $row['apr_effective'] : null;
                $belowNominal = $nominal > 0 && $effective !== null && $effective > 0 && $effective < $nominal - 0.5;
            @endphp
            <tr class="hover:bg-[#fafafa] dark:hover:bg-white/5 transition-colors">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                        <div class="w-2.5 h-2.5 rounded-full flex-shrink-0" style="background-color: {{ $row['color'] }}"></div>
                        <span class="font-semibold text-[#373737] dark:text-white">{{ $row['label'] }}</span>
                        @if($row['pending'])
                        <span class="text-[11px] bg-amber-100 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 px-1.5 py-0.5 rounded-full font-semibold">Pendiente</span>
                        @endif
                    </div>
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-semibold text-positive">
                    {{ $row['interest_prev'] > 0 ? '+$'.number_format($row['interest_prev'], 2) : '—' }}
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-bold text-positive">
                    {{ $row['interest_sum'] > 0 ? '+$'.number_format($row['interest_sum'], 2) : '—' }}
                </td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787]">
                    {{ $nominal > 0 ? number_format($nominal, 2).'%' : '—' }}
                    @if($nominal > 0 && $cap)
                    <span class="block text-[11px] text-[#878787]">hasta ${{ number_format($cap, 2) }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-bold {{ $belowNominal ? 'text-warn' : 'text-[#373737] dark:text-white' }}">
                    {{ $effective !== null && $effective > 0 ? number_format($effective, 2).'%' : '—' }}
                </td>
                <td class="px-4 py-3 text-right text-xs text-[#878787] hidden sm:table-cell">
                    {{ $row['last_capture'] ? $row['last_capture']->translatedFormat('j M Y') : '—' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <p class="px-4 py-3 text-[11px] text-[#878787] border-t border-[#ababab]/10">
        APR efectivo = interés capturado ÷ saldo promedio mensual, anualizado. Si queda por debajo del nominal
        (en ámbar) suele deberse a retención de ISR o a saldo por arriba del tope de la tasa promocional.
    </p>
</div>

@endif

{{-- ════════════════════════════════════════════════════════════════
     REPORTE POR FUENTE
     ════════════════════════════════════════════════════════════════ --}}
@else

@php $monthCarbon = \Illuminate\Support\Carbon::createFromFormat('Y-m', $month); @endphp

<div class="bg-white dark:bg-[#2a2a2a] rounded-xl border border-[#ababab]/20 p-4 text-center mb-5">
    <p class="text-[11px] text-[#878787] uppercase tracking-wider mb-1">Ingresos totales {{ $monthCarbon->translatedFormat('F Y') }}</p>
    <p class="text-2xl font-bold text-positive tabular-nums">${{ number_format($totalIncome, 2) }}</p>
</div>

{{-- Evolución últimos 6 meses --}}
<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm p-4 mb-5">
    <h3 class="text-sm font-bold text-[#373737] dark:text-white mb-4">Ingresos últimos 6 meses</h3>
    <div class="relative" style="height:200px">
        <canvas id="sourcesChart" role="img" aria-label="Ingresos de los últimos 6 meses"></canvas>
    </div>
</div>

@if($bySource->isEmpty())
<x-card class="text-center py-12">
    <p class="text-[#878787] text-sm">Sin ingresos registrados en {{ $monthCarbon->translatedFormat('F Y') }}</p>
</x-card>
@else

<div class="bg-white dark:bg-[#2a2a2a] rounded-2xl border border-[#ababab]/15 shadow-sm overflow-hidden">

    {{-- Móvil: lista tocable (abre los ingresos de esa fuente en el mes) --}}
    <ul class="sm:hidden divide-y divide-[#ababab]/10">
        @foreach($bySource as $src)
        @php
            $pct   = $totalIncome > 0 ? ($src['total'] / $totalIncome * 100) : 0;
            $drill = route('transactions.index', array_filter([
                'source_id' => $src['id'] ?? 'none', 'type' => 'income', 'account_id' => $accountId,
                'from' => $monthCarbon->copy()->startOfMonth()->toDateString(),
                'to'   => $monthCarbon->copy()->endOfMonth()->toDateString(),
            ]));
        @endphp
        <li>
            <a href="{{ $drill }}" class="flex items-center gap-3 px-4 py-3 min-h-[60px] active:bg-[#efeded] dark:active:bg-white/5">
                <span class="w-9 h-9 rounded-xl bg-[#76a72b]/15 flex items-center justify-center flex-shrink-0 text-sm font-bold text-positive">{{ mb_strtoupper(mb_substr($src['name'], 0, 1)) }}</span>
                <span class="flex-1 min-w-0">
                    <span class="flex items-baseline justify-between gap-3">
                        <span class="text-sm font-semibold text-[#373737] dark:text-white truncate">{{ $src['name'] }}</span>
                        <span class="text-sm font-bold tabular-nums text-positive flex-shrink-0">+${{ number_format($src['total'], 2) }}</span>
                    </span>
                    <span class="mt-1.5 flex items-center gap-2">
                        <span class="flex-1 h-1.5 bg-[#efeded] dark:bg-white/10 rounded-full overflow-hidden">
                            <span class="block h-full rounded-full bg-[#76a72b]" style="width:{{ number_format($pct, 1) }}%"></span>
                        </span>
                        <span class="text-xs tabular-nums text-[#878787] w-24 text-right flex-shrink-0">{{ number_format($pct, 1) }}% · {{ $src['count'] }} {{ $src['count'] === 1 ? 'mov.' : 'movs.' }}</span>
                    </span>
                </span>
            </a>
        </li>
        @endforeach
    </ul>

    <table class="hidden sm:table w-full text-sm">
        <thead>
            <tr class="border-b border-[#ababab]/10">
                <th class="px-4 py-3 text-left text-[11px] font-bold text-[#878787] uppercase tracking-wider">Fuente</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">Total</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider">%</th>
                <th class="px-4 py-3 text-right text-[11px] font-bold text-[#878787] uppercase tracking-wider hidden sm:table-cell">Movs.</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-[#ababab]/10">
            @foreach($bySource as $src)
            @php
                $pct = $totalIncome > 0 ? ($src['total'] / $totalIncome * 100) : 0;
                $drill = route('transactions.index', array_filter([
                    'source_id' => $src['id'] ?? 'none', 'type' => 'income', 'account_id' => $accountId,
                    'from' => $monthCarbon->copy()->startOfMonth()->toDateString(),
                    'to'   => $monthCarbon->copy()->endOfMonth()->toDateString(),
                ]));
            @endphp
            <tr class="hover:bg-[#fafafa] dark:hover:bg-white/5 transition-colors cursor-pointer" onclick="window.location='{{ $drill }}'">
                <td class="px-4 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-7 h-7 rounded-lg bg-[#76a72b]/15 flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-bold text-positive">{{ mb_strtoupper(mb_substr($src['name'], 0, 1)) }}</span>
                        </div>
                        <div>
                            <a href="{{ $drill }}" class="font-semibold text-[#373737] dark:text-white hover:text-positive transition-colors">{{ $src['name'] }}</a>
                            <div class="h-1 bg-[#efeded] dark:bg-white/10 rounded-full mt-1 w-24 overflow-hidden">
                                <div class="h-full rounded-full bg-[#76a72b]" style="width:{{ number_format($pct, 1) }}%"></div>
                            </div>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-3 text-right tabular-nums font-bold text-positive">+${{ number_format($src['total'], 2) }}</td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787]">{{ number_format($pct, 1) }}%</td>
                <td class="px-4 py-3 text-right tabular-nums text-[#878787] hidden sm:table-cell">{{ $src['count'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@endif
@endif

{{-- ── Chart.js ─────────────────────────────────────────────────── --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
Chart.defaults.font.family = "'Roboto', system-ui, sans-serif";
Chart.defaults.color = '#878787';
// Animación corta y con salida rápida: el reporte se consulta, no se contempla
Chart.defaults.animation.duration = 300;
Chart.defaults.animation.easing = 'easeOutQuart';

@if($type === 'annual')
new Chart(document.getElementById('annualChart'), {
    type: 'bar',
    data: {
        labels: @json($monthLabels),
        datasets: [
            {
                label: 'Ingresos',
                data: @json($incomes),
                backgroundColor: '#76a72b88',
                borderColor: '#76a72b',
                borderWidth: 1.5,
                borderRadius: 6,
            },
            {
                label: 'Egresos',
                data: @json($expenses),
                backgroundColor: '#ef444488',
                borderColor: '#ef4444',
                borderWidth: 1.5,
                borderRadius: 6,
            },
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: { callback: v => '$' + v.toLocaleString('es-MX') }
            },
            x: { grid: { display: false } }
        }
    }
});

@elseif($type === 'categories')
@if($byCategory->isNotEmpty())
// Con decenas de categorías la dona es ilegible: las 7 mayores y el resto junto como «Otras»
(function () {
    const top = 7;
    const labels = @json($catLabels), totals = @json($catTotals), colors = @json($catColors);
    if (labels.length > top + 1) {
        const rest = totals.slice(top).reduce((sum, n) => sum + Number(n), 0);
        labels.splice(top, labels.length, 'Otras (' + (labels.length - top) + ')');
        totals.splice(top, totals.length, rest);
        colors.splice(top, colors.length, '#ababab');
    }
    window.__catDonut = { labels, totals, colors };
})();
new Chart(document.getElementById('catChart'), {
    type: 'doughnut',
    data: {
        labels: window.__catDonut.labels,
        datasets: [{
            data: window.__catDonut.totals,
            backgroundColor: window.__catDonut.colors,
            borderWidth: 2,
            borderColor: '#ffffff',
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: ctx => ' $' + ctx.raw.toLocaleString('es-MX', {minimumFractionDigits:2})
                }
            }
        }
    }
});
@endif

@elseif($type === 'yields')
@if($yieldRows->isNotEmpty())
new Chart(document.getElementById('yieldsChart'), {
    type: 'bar',
    data: {
        labels: @json($yieldLabels),
        datasets: @json($yieldDatasets),
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'top' },
            tooltip: {
                callbacks: {
                    label: ctx => ' ' + ctx.dataset.label + ': $' + ctx.raw.toLocaleString('es-MX', {minimumFractionDigits:2})
                }
            }
        },
        scales: {
            x: { stacked: true, grid: { display: false } },
            y: {
                stacked: true,
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: { callback: v => '$' + v.toLocaleString('es-MX') }
            }
        }
    }
});
@endif

@else
new Chart(document.getElementById('sourcesChart'), {
    type: 'bar',
    data: {
        labels: @json($srcLabels),
        datasets: [{
            label: 'Ingresos',
            data: @json($srcMonths),
            backgroundColor: '#76a72b88',
            borderColor: '#76a72b',
            borderWidth: 1.5,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: { callback: v => '$' + v.toLocaleString('es-MX') }
            },
            x: { grid: { display: false } }
        }
    }
});
@endif
</script>

</x-app-layout>
