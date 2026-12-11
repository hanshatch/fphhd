<x-app-layout title="Importar movimientos">
  {{-- Mismo ancho que la barra fija de abajo para que queden alineadas --}}
  <div class="max-w-3xl mx-auto">
    <x-page-header title="Importar a {{ $account->name }}" :back="route('accounts.show', $account)" />

    @php
        // Solo se ocultan los que SEGURO ya existen; un «posible duplicado» se decide a la vista
        $dupes = collect($rows)->filter(fn ($r) => $r['duplicate'] && ! ($r['duplicate']['possible'] ?? false))->count();
        $maybe = collect($rows)->filter(fn ($r) => $r['duplicate'] && ($r['duplicate']['possible'] ?? false))->count();
        $twins = collect($rows)->filter(fn ($r) => $r['twin'] ?? null)->count();
        $recs  = collect($rows)->filter(fn ($r) => $r['recurring'] ?? null)->count();
        $blank = collect($rows)->filter(fn ($r) => $r['undated'] ?? false)->count();
    @endphp

    @if(empty($rows))
    <x-card class="text-center py-12">
        <p class="text-[#878787] font-medium text-sm">No encontré movimientos legibles en la captura.</p>
        <p class="text-xs text-[#878787] mt-1">Prueba con un recorte más cerrado a la lista de cargos.</p>
        <x-btn href="{{ route('accounts.show', $account) }}" variant="secondary" class="mt-4 text-sm">Volver a la cuenta</x-btn>
    </x-card>
    @else

    <p class="text-sm text-[#878787] mb-3">
        Detecté <strong class="text-[#373737] dark:text-white">{{ count($rows) }}</strong> movimientos.
        Revisa la categoría de cada uno y desmarca los que no quieras registrar.
        @if($dupes)
            <span class="text-amber-600 font-semibold">{{ $dupes }} parecen ya registrados</span> y están ocultos; usa «Todos» para verlos.
        @endif
        @if($maybe)
            <span class="text-amber-600 font-semibold">{{ $maybe }} {{ $maybe === 1 ? 'se parece' : 'se parecen' }} a algo registrado en otra fecha</span>:
            {{ $maybe === 1 ? 'está desmarcado' : 'están desmarcados' }}; márcalo si es un movimiento distinto.
        @endif
        @if($blank)
            <span class="text-negative font-semibold">{{ $blank }} sin fecha legible</span>:
            escribe la fecha real de los que quieras registrar y se marcan solos.
        @endif
        @if($twins)
            <span class="text-blue-600 font-semibold">{{ $twins }} {{ $twins === 1 ? 'parece transferencia' : 'parecen transferencias' }} entre tus cuentas</span>:
            el otro lado ya está registrado y se convertirá en transferencia, sin duplicar.
        @endif
        @if($recs)
            <span class="text-positive font-semibold">{{ $recs }} {{ $recs === 1 ? 'corresponde' : 'corresponden' }} a cargos recurrentes</span>
            y se aplicarán con el monto real.
        @endif
    </p>

    <form method="POST" action="{{ route('accounts.import.store', [$account, $token]) }}" x-data="{ showAll: {{ $dupes ? 'false' : 'true' }} }">
        @csrf

        {{-- La captura parece de otra cuenta: no se registra sin confirmarlo --}}
        @if($warning ?? null)
        <div class="mb-3 rounded-xl border border-red-300 bg-red-50 dark:bg-red-500/10 dark:border-red-500/40 p-3">
            <p class="text-sm font-bold text-red-600">⚠️ ¿Cuenta equivocada?</p>
            <p class="mt-1 text-sm text-[#373737] dark:text-white">{{ $warning }}</p>
            <label class="mt-2 flex items-center gap-3 min-h-[44px] cursor-pointer">
                <input type="checkbox" name="confirm_account" value="1" required
                       class="w-5 h-5 rounded border-[#ababab] text-positive focus:ring-[#76a72b]">
                <span class="text-sm font-semibold text-[#373737] dark:text-white">Sí, es de «{{ $account->displayLabel() }}»</span>
            </label>
            @error('confirm_account')<p class="mt-1.5 text-xs text-red-500">{{ $message }}</p>@enderror
            <a href="{{ route('accounts.index') }}" class="mt-1 inline-block text-xs font-semibold text-red-600 hover:underline">No, elegir otra cuenta</a>
        </div>
        @endif

        {{-- Entre dos capturas quedaron días sin cubrir: lo de en medio no se va a registrar --}}
        @if($gaps ?? [])
        <div class="mb-3 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-500/10 dark:border-amber-500/40 p-3">
            <p class="text-sm font-bold text-amber-700 dark:text-amber-400">⚠️ Puede faltar una captura</p>
            <p class="mt-1 text-sm text-[#373737] dark:text-white">
                Tus capturas no traen ningún movimiento {{ implode(' ni ', $gaps) }}.
                Si la cuenta se movió esos días, sube también esa parte o el saldo no va a cuadrar.
            </p>
        </div>
        @endif

        {{-- Los ya registrados estorban al revisar: se ocultan hasta que se pidan --}}
        @if($dupes)
        <div class="flex items-center gap-1 p-1 mb-3 rounded-xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/30 w-full sm:w-fit" role="group" aria-label="Qué movimientos mostrar">
            <button type="button" x-on:click="showAll = false" x-bind:aria-pressed="!showAll"
                class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#76a72b]"
                x-bind:class="!showAll ? 'bg-[#76a72b] text-white' : 'text-[#878787] hover:text-[#373737] dark:hover:text-white'">
                Por registrar <span class="tabular-nums opacity-80">{{ count($rows) - $dupes }}</span>
            </button>
            <button type="button" x-on:click="showAll = true" x-bind:aria-pressed="showAll"
                class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#76a72b]"
                x-bind:class="showAll ? 'bg-[#76a72b] text-white' : 'text-[#878787] hover:text-[#373737] dark:hover:text-white'">
                Todos <span class="tabular-nums opacity-80">{{ count($rows) }}</span>
            </button>
        </div>

        @if(count($rows) === $dupes)
        <x-card class="text-center py-10 px-6 mb-3" x-show="!showAll">
            <p class="text-sm font-semibold text-[#373737] dark:text-white">Todo lo de esta captura ya está registrado.</p>
            <x-btn type="button" variant="secondary" class="mt-3 text-sm" x-on:click="showAll = true">Ver los {{ $dupes }} movimientos</x-btn>
        </x-card>
        @endif
        @endif

        <div class="space-y-2 mb-24">
            @foreach($rows as $i => $row)
                @include('pages.accounts._import-row', ['name' => 'rows'])
            @endforeach
        </div>

        {{-- Cuadre opcional contra el saldo del banco --}}
        <x-card class="p-3 mt-3 mb-24">
            <p class="text-sm font-semibold text-[#373737] dark:text-white">¿Cuánto dice el banco que tienes? <span class="font-normal text-[#878787]">(opcional)</span></p>
            <p class="mt-1 text-xs text-[#878787]">Al registrar comparo el saldo. En ahorro e inversión, si faltan rendimientos que la app del banco no lista, los registro como interés; cualquier otra diferencia te la aviso.</p>
            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($balanced as $b)
                <label class="block">
                    <span class="text-xs font-semibold text-[#373737] dark:text-white">{{ $b->displayLabel() }}{{ $b->isCredit() ? ' (lo que debes)' : '' }}</span>
                    <input type="text" inputmode="decimal" name="balances[{{ $b->id }}]" value="{{ old('balances.' . $b->id) }}" placeholder="$0.00"
                           class="mt-1 w-full rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-3 py-2 text-sm tabular-nums text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                </label>
                @endforeach
            </div>
        </x-card>

        {{-- Barra fija inferior --}}
        <div class="fixed bottom-20 lg:bottom-4 left-0 lg:left-60 right-0 pl-4 pr-20 lg:px-4 z-40 pointer-events-none">
            <div class="max-w-3xl mx-auto flex gap-2 pointer-events-auto">
                <x-btn href="{{ route('accounts.show', $account) }}" variant="secondary" class="flex-1 text-center">Cancelar</x-btn>
                <x-btn type="submit" class="flex-[2] text-center">
                    Registrar seleccionados
                </x-btn>
            </div>
        </div>
    </form>
    @endif
  </div>
</x-app-layout>
