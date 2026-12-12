<x-app-layout title="Cuentas">

@php
$typeConfig = [
    'debit'      => ['label' => 'Cuentas bancarias',      'color' => '#76a72b', 'icon' => 'bank'],
    'savings'    => ['label' => 'Cajas de ahorro',         'color' => '#3b82f6', 'icon' => 'savings'],
    'investment' => ['label' => 'Inversiones',             'color' => '#8b5cf6', 'icon' => 'investment'],
    'cash'       => ['label' => 'Efectivo',                'color' => '#f97316', 'icon' => 'cash'],
    'credit'     => ['label' => 'Tarjetas de crédito',     'color' => '#ef4444', 'icon' => 'credit'],
];
$instLabels = [
    'banamex' => 'Banamex', 'klar' => 'Klar', 'mercadopago' => 'MercadoPago', 'nu' => 'Nu', 'openbank' => 'OpenBank',
    'revolut' => 'Revolut', 'amex' => 'American Express', 'efectivo' => 'Efectivo', 'other' => 'Otra',
];
@endphp

{{-- ── Header página ────────────────────────────────────────────── --}}
<x-page-header title="Cuentas"
    action-route="{{ route('accounts.create') }}"
    action-label="Nueva cuenta" />

{{-- ── Patrimonio neto ───────────────────────────────────────────── --}}
<div class="rounded-2xl p-5 mb-4" style="background:#373737">
    <p class="text-xs font-semibold text-white/50 uppercase tracking-wider mb-1">Patrimonio neto</p>
    <p class="text-3xl font-bold text-white tabular-nums">
        {{ bccomp((string) $netWorth, '0', 2) < 0 ? '−' : '' }}${{ number_format(abs((float)$netWorth), 2) }}
        <span class="text-base font-normal text-white/40 ml-1">MXN</span>
    </p>
    @if($groups->isNotEmpty())
    <dl class="mt-4 pt-4 border-t border-white/10 grid grid-cols-2 gap-4">
        <div>
            <dt class="text-[11px] font-semibold text-white/50 uppercase tracking-wider">Lo que tienes</dt>
            <dd class="mt-0.5 text-base font-bold tabular-nums text-[#9bd13f]">${{ number_format((float) $assets, 2) }}</dd>
        </div>
        <div>
            <dt class="text-[11px] font-semibold text-white/50 uppercase tracking-wider">Lo que debes</dt>
            <dd class="mt-0.5 text-base font-bold tabular-nums {{ bccomp((string) $debts, '0', 2) > 0 ? 'text-[#ff8a8a]' : 'text-white/60' }}">${{ number_format((float) $debts, 2) }}</dd>
        </div>
    </dl>
    @endif
</div>

{{-- ── Importar de todas las cuentas a la vez ───────────────────── --}}
@if($groups->isNotEmpty())
<a href="{{ route('import.create') }}"
   class="mb-5 flex items-center gap-3 rounded-2xl border border-[#ababab]/30 bg-white dark:bg-[#2a2a2a] px-4 py-3 min-h-[60px] hover:border-[#76a72b] transition-colors">
    <span class="w-10 h-10 rounded-xl bg-[#76a72b]/10 text-positive flex items-center justify-center flex-shrink-0">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
    </span>
    <span class="flex-1 min-w-0">
        <span class="block text-sm font-bold text-[#373737] dark:text-white">Importar capturas</span>
        <span class="block text-xs text-[#878787]">De todas tus cuentas a la vez, con las transferencias ya unidas</span>
    </span>
    <svg class="w-4 h-4 text-[#878787] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
</a>
@endif

@if($groups->isEmpty())
<x-card class="text-center py-16">
    <svg class="mx-auto w-12 h-12 text-[#878787] mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
    </svg>
    <p class="text-[#878787] font-medium">Aún no tienes cuentas</p>
    <p class="text-[#878787] text-sm mt-1">Agrega tus cuentas bancarias, cajas de ahorro y tarjetas</p>
    <x-btn href="{{ route('accounts.create') }}" class="mt-4">Crear primera cuenta</x-btn>
</x-card>
@else

{{-- En pantallas anchas los grupos van en dos columnas --}}
<div class="space-y-4 xl:space-y-0 xl:grid xl:grid-cols-2 xl:gap-4 xl:items-start">
@foreach($groups as $type => $items)
@php
    $cfg   = $typeConfig[$type] ?? ['label' => $type, 'color' => '#878787', 'icon' => 'bank'];
    $total = $groupTotals[$type] ?? 0;
    $isCredit = $type === 'credit';
@endphp

{{-- ── Tarjeta de grupo ─────────────────────────────────────── --}}
<div class="rounded-2xl overflow-hidden shadow-sm border border-white/10">

    {{-- Header del grupo --}}
    <div class="px-4 py-3.5 flex items-center gap-3" style="background-color: {{ $cfg['color'] }}">

        {{-- Ícono del tipo --}}
        <div class="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center flex-shrink-0">
            @if($cfg['icon'] === 'bank')
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            @elseif($cfg['icon'] === 'savings')
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
            </svg>
            @elseif($cfg['icon'] === 'investment')
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
            </svg>
            @elseif($cfg['icon'] === 'cash')
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z"/>
            </svg>
            @else
            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            @endif
        </div>

        <div class="flex-1 min-w-0">
            <p class="text-white font-bold text-sm">{{ $cfg['label'] }}</p>
            <p class="text-white/70 text-xs tabular-nums">
                ${{ number_format(abs($total), 2) }} MXN
                @if($isCredit && $total > 0)
                <span class="text-white/50">deuda</span>
                @endif
            </p>
        </div>

        <a href="{{ route('accounts.create', ['type' => $type]) }}"
           class="w-11 h-11 flex items-center justify-center rounded-full bg-white/20 hover:bg-white/30 transition-colors flex-shrink-0"
           aria-label="Nueva cuenta en {{ $cfg['label'] }}">
            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
        </a>
    </div>

    {{-- Cuentas del grupo --}}
    <div class="bg-white dark:bg-[#2a2a2a] divide-y divide-[#ababab]/10">
        @foreach($items as $item)
        @php
            $account = $item['account'];
            $balance = $item['balance'];
            $card    = $isCredit ? $account->creditCard : null;
            $limit   = $card && (float) $card->credit_limit > 0 ? (float) $card->credit_limit : null;
            $used    = $limit && (float) $balance > 0 ? min(100, (int) round((float) $balance / $limit * 100)) : null;
            $negative = bccomp((string) $balance, '0', 2) < 0;
        @endphp

        <div class="relative flex items-center gap-3 px-4 py-3.5 min-h-[68px] hover:bg-[#f9f9f9] dark:hover:bg-white/5 transition-colors group {{ $account->is_active ? '' : 'opacity-60' }}">

            {{-- Liga real (⌘clic, Tab); el lápiz queda por encima con z-10 --}}
            <a href="{{ route('accounts.show', $account) }}" class="absolute inset-0" aria-label="{{ $account->name }}"></a>

            {{-- Logo / inicial --}}
            <div class="w-10 h-10 rounded-xl flex-shrink-0 flex items-center justify-center overflow-hidden"
                 style="background-color: {{ $account->color ?? $cfg['color'] }}20">
                @if($account->logo_path)
                    <img src="{{ $account->logoUrl() }}" alt="{{ $account->name }}" class="w-7 h-7 object-contain">
                @else
                    <span class="font-bold text-sm" style="color: {{ $account->color ?? $cfg['color'] }}">
                        {{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}
                    </span>
                @endif
            </div>

            {{-- Info --}}
            <div class="flex-1 min-w-0">
                @php
                    // Cajas de ahorro / inversión: tasa y tope a la vista, solo informativos
                    $showYield = in_array($account->type, ['savings', 'investment'], true) && $account->invest_apr;
                    $cap       = $account->invest_cap !== null ? (float) $account->invest_cap : null;
                @endphp
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-[#373737] dark:text-white text-sm truncate">{{ $account->name }}</span>
                    @if($showYield)
                    <span class="text-xs bg-[#76a72b]/10 text-positive px-1.5 py-0.5 rounded-full font-bold flex-shrink-0 tabular-nums">
                        {{ rtrim(rtrim(number_format((float) $account->invest_apr, 2), '0'), '.') }}%
                    </span>
                    @endif
                    @if(! $account->is_active)
                    <span class="text-xs bg-[#efeded] dark:bg-white/10 text-[#878787] px-1.5 py-0.5 rounded-full font-medium flex-shrink-0">Inactiva</span>
                    @endif
                </div>
                <p class="text-xs text-[#878787] mt-0.5 truncate">
                    {{ $instLabels[$account->institution] ?? $account->institution }}
                    @if($account->bank_last4)· ••{{ $account->bank_last4 }}@endif
                    @if($showYield && $cap)
                        · tope ${{ number_format($cap, 2) }}
                    @endif
                </p>
                {{-- Tarjetas: cuánto del límite llevas usado --}}
                @if($used !== null)
                <div class="mt-1.5 flex items-center gap-2">
                    <div class="flex-1 h-1.5 rounded-full bg-[#efeded] dark:bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full {{ $used >= 80 ? 'bg-[#ef4444]' : ($used >= 50 ? 'bg-[#f59e0b]' : 'bg-[#76a72b]') }}" style="width: {{ $used }}%"></div>
                    </div>
                    <span class="text-xs tabular-nums text-[#878787] flex-shrink-0">{{ $used }}% de ${{ number_format($limit, 0) }}</span>
                </div>
                @endif
            </div>

            {{-- Saldo --}}
            <div class="text-right flex-shrink-0">
                {{-- Débito en números rojos (sobregiro) lleva su signo; una tarjeta con saldo negativo es saldo a favor --}}
                <p class="font-bold text-sm tabular-nums {{ $isCredit ? ($negative ? 'text-positive' : 'text-negative') : ($negative ? 'text-negative' : 'text-[#373737] dark:text-white') }}">
                    {{ ! $isCredit && $negative ? '−' : '' }}${{ number_format(abs((float)$balance), 2) }}
                </p>
                <p class="text-xs text-[#878787]">
                    @if($isCredit && $negative) a favor
                    @elseif($card && $card->payment_day) paga el {{ $card->payment_day }}
                    @else MXN
                    @endif
                </p>
            </div>

            {{-- Acción editar: con mouse aparece al pasar por la fila --}}
            <a href="{{ route('accounts.edit', $account) }}" title="Editar cuenta"
               class="row-actions relative z-10 hidden sm:flex w-10 h-10 items-center justify-center text-[#878787] hover:text-positive hover:bg-[#76a72b]/10 rounded-lg transition-colors flex-shrink-0">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </a>
        </div>
        @endforeach
    </div>

</div>{{-- /grupo --}}
@endforeach
</div>

@endif
</x-app-layout>
