<x-app-layout title="Confirmar importación">
<div class="max-w-3xl mx-auto">
    <x-page-header title="Confirmar importación" :back="route('import.create')" />

    @php
        $all     = $sections->flatMap(fn ($s) => $s['rows']);
        $known   = $all->filter(fn ($r) => $r['duplicate'] && ! ($r['duplicate']['possible'] ?? false))->count();
        $fresh   = $all->filter(fn ($r) => ! $r['duplicate'] && empty($r['paired']))->count();
        $linked  = $all->filter(fn ($r) => ! empty($r['twin']))->count();
    @endphp

    {{-- Capturas sin cuenta: se asignan antes de confirmar --}}
    @foreach($unassigned as $index => $img)
    <x-card class="p-3 mb-3 border-amber-300 dark:border-amber-500/40">
        <p class="text-sm font-bold text-[#373737] dark:text-white">¿De qué cuenta es esta captura?</p>
        <p class="mt-0.5 text-xs text-[#878787]">
            {{ $img['count'] }} {{ $img['count'] === 1 ? 'movimiento' : 'movimientos' }}{{ $img['title'] ? ' · pantalla «' . $img['title'] . '»' : '' }}
            @if($img['sample']) · empieza con: {{ implode(', ', $img['sample']) }} @endif
        </p>
        <form method="POST" action="{{ route('import.assign', $batch) }}" class="mt-2 flex gap-2">
            @csrf
            <input type="hidden" name="index" value="{{ $index }}">
            <select name="account_id" required aria-label="Cuenta de la captura"
                class="flex-1 min-w-0 min-h-[44px] rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-3 text-sm text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                <option value="">Elige la cuenta</option>
                @foreach($choices as $choice)
                <option value="{{ $choice->id }}">{{ $choice->displayLabel() }}</option>
                @endforeach
            </select>
            <x-btn type="submit" class="flex-shrink-0">Asignar</x-btn>
        </form>
    </x-card>
    @endforeach

    @if($failed->isNotEmpty())
    <p class="mb-3 text-sm text-negative">
        {{ $failed->count() === 1 ? 'Una captura no se pudo leer' : $failed->count() . ' capturas no se pudieron leer' }}:
        vuelve a subirla{{ $failed->count() === 1 ? '' : 's' }} en otra importación.
    </p>
    @endif

    @if($sections->isEmpty())
    <x-card class="text-center py-12 px-6">
        <p class="text-sm font-semibold text-[#373737] dark:text-white">
            {{ $unassigned->isNotEmpty() ? 'Asigna la cuenta de cada captura para ver sus movimientos.' : 'No encontré movimientos legibles en las capturas.' }}
        </p>
        <x-btn href="{{ route('import.create') }}" variant="secondary" class="mt-4 text-sm">Subir otras capturas</x-btn>
    </x-card>
    @else

    <p class="text-sm text-[#878787] mb-3">
        Revisé {{ $sections->count() === 1 ? '1 cuenta' : $sections->count() . ' cuentas' }}:
        <strong class="text-[#373737] dark:text-white">{{ $fresh }} {{ $fresh === 1 ? 'movimiento nuevo' : 'movimientos nuevos' }}</strong> por confirmar.
        @if($pairs)
            <span class="text-blue-600 font-semibold">{{ $pairs === 1 ? '1 movimiento sale' : $pairs . ' movimientos salen' }} de una cuenta tuya y {{ $pairs === 1 ? 'llega' : 'llegan' }} a otra</span>:
            {{ $pairs === 1 ? 'queda' : 'quedan' }} como una sola transferencia.
        @endif
        @if($linked)
            <span class="text-blue-600 font-semibold">{{ $linked }} ya {{ $linked === 1 ? 'tenía' : 'tenían' }} su otro lado registrado</span> y se {{ $linked === 1 ? 'convierte' : 'convierten' }} en transferencia.
        @endif
        @if($known)
            <span class="text-amber-600 font-semibold">{{ $known }} ya estaban registrados</span> y están ocultos.
        @endif
    </p>

    <form method="POST" action="{{ route('import.store', $batch) }}" x-data="{ showAll: false }">
        @csrf

        @if($known || $pairs)
        <div class="flex items-center gap-1 p-1 mb-3 rounded-xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/30 w-full sm:w-fit" role="group" aria-label="Qué movimientos mostrar">
            <button type="button" data-no-spinner="true" x-on:click="showAll = false" x-bind:aria-pressed="!showAll"
                class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#76a72b]"
                x-bind:class="!showAll ? 'bg-[#76a72b] text-white' : 'text-[#878787] hover:text-[#373737] dark:hover:text-white'">
                Por confirmar
            </button>
            <button type="button" data-no-spinner="true" x-on:click="showAll = true" x-bind:aria-pressed="showAll"
                class="flex-1 sm:flex-none min-h-[44px] px-4 rounded-lg text-sm font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#76a72b]"
                x-bind:class="showAll ? 'bg-[#76a72b] text-white' : 'text-[#878787] hover:text-[#373737] dark:hover:text-white'">
                Todos <span class="tabular-nums opacity-80">{{ $all->count() }}</span>
            </button>
        </div>
        @endif

        <div class="space-y-6 mb-24">
            @foreach($sections as $accountId => $section)
            @php
                $account    = $section['account'];
                $rows       = $section['rows'];
                $recurrings = $section['recurrings'];
                $others     = $everyone->where('id', '<>', $account->id);
                $pending    = collect($rows)->filter(fn ($r) => ! $r['duplicate'] && empty($r['paired']))->count();
                $arrivals   = collect($rows)->filter(fn ($r) => ! empty($r['paired']))->count();
            @endphp
            <section aria-labelledby="cuenta-{{ $accountId }}">
                <input type="hidden" name="accounts[{{ $accountId }}][present]" value="1">

                <div class="flex items-start justify-between gap-3 mb-2">
                    <div class="min-w-0">
                        <h2 id="cuenta-{{ $accountId }}" class="text-base font-bold text-[#373737] dark:text-white truncate">{{ $account->displayLabel() }}</h2>
                        <p class="text-xs text-[#878787]">
                            {{ $section['images']->count() === 1 ? '1 captura' : $section['images']->count() . ' capturas' }} ·
                            {{ $pending === 0 ? 'nada nuevo' : ($pending === 1 ? '1 por confirmar' : $pending . ' por confirmar') }}@if($arrivals) · {{ $arrivals === 1 ? '1 llegada de transferencia' : $arrivals . ' llegadas de transferencia' }}@endif
                        </p>
                    </div>
                    {{-- Corregir la cuenta de una captura de esta sección --}}
                    <details class="relative flex-shrink-0">
                        <summary class="min-h-[44px] flex items-center text-xs font-semibold text-[#878787] hover:text-[#373737] dark:hover:text-white list-none">¿No es esta cuenta?</summary>
                        <div class="absolute right-0 z-30 mt-1 w-72 max-w-[calc(100vw-2rem)] rounded-xl bg-white dark:bg-[#2a2a2a] border border-[#ababab]/30 shadow-xl p-3 space-y-3">
                            @foreach($section['images'] as $index => $img)
                            <div>
                                <p class="text-xs text-[#878787]">
                                    Captura de {{ $img['count'] }} {{ $img['count'] === 1 ? 'movimiento' : 'movimientos' }}@if($img['sample']): {{ implode(', ', $img['sample']) }}@endif
                                </p>
                                <div class="mt-1 flex gap-2">
                                    <select name="account_id" form="assign-{{ $index }}" aria-label="Cuenta correcta"
                                        class="flex-1 min-w-0 min-h-[44px] rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-2 text-xs text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                                        @foreach($choices as $choice)
                                        <option value="{{ $choice->id }}" @selected($choice->id === $account->id)>{{ $choice->displayLabel() }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" form="assign-{{ $index }}"
                                        class="min-h-[44px] px-3 rounded-lg bg-[#efeded] dark:bg-white/10 text-xs font-semibold text-[#373737] dark:text-white">Mover</button>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </details>
                </div>

                @foreach($section['gaps'] as $gap)
                <p class="mb-2 text-xs text-warn">Tus capturas de esta cuenta no traen ningún movimiento {{ $gap }}; si se movió esos días, falta una captura.</p>
                @endforeach

                <div class="space-y-2">
                    @forelse($rows as $i => $row)
                        @include('pages.accounts._import-row', ['name' => "accounts[{$accountId}][rows]"])
                    @empty
                        <p class="text-sm text-[#878787]">No encontré movimientos legibles para esta cuenta.</p>
                    @endforelse
                    @if($rows && $pending === 0)
                    <p class="text-sm text-[#878787]" x-show="!showAll">
                        @if($arrivals)
                            Nada que hacer aquí: {{ $arrivals === 1 ? 'la transferencia que llega se registra' : 'las transferencias que llegan se registran' }} desde la cuenta de donde sale{{ $arrivals === 1 ? '' : 'n' }}{{ count($rows) > $arrivals ? ', y lo demás ya estaba registrado' : '' }}.
                        @else
                            Todo lo de esta cuenta ya estaba registrado.
                        @endif
                    </p>
                    @endif
                </div>

                <label class="mt-2 flex items-center gap-2">
                    <span class="text-xs text-[#878787] flex-1">Saldo que dice el banco{{ $account->isCredit() ? ' (lo que debes)' : '' }}, para comprobar que cuadre <span class="opacity-70">(opcional)</span></span>
                    <input type="text" inputmode="decimal" name="balances[{{ $accountId }}]" placeholder="$0.00"
                           class="w-32 min-h-[44px] rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-3 text-sm tabular-nums text-right text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                </label>
            </section>
            @endforeach
        </div>

        {{-- Barra fija inferior --}}
        <div class="fixed bottom-20 lg:bottom-4 left-0 lg:left-60 right-0 pl-4 pr-20 lg:px-4 z-40 pointer-events-none">
            <div class="max-w-3xl mx-auto flex gap-2 pointer-events-auto">
                <x-btn href="{{ route('accounts.index') }}" variant="secondary" class="flex-1 text-center">Cancelar</x-btn>
                <x-btn type="submit" class="flex-[2] text-center">Registrar seleccionados</x-btn>
            </div>
        </div>
    </form>

    {{-- Formularios para mover una captura de cuenta (fuera del formulario principal) --}}
    @foreach($sections as $section)
        @foreach($section['images'] as $index => $img)
        <form id="assign-{{ $index }}" method="POST" action="{{ route('import.assign', $batch) }}" class="hidden">
            @csrf
            <input type="hidden" name="index" value="{{ $index }}">
        </form>
        @endforeach
    @endforeach
    @endif
</div>
</x-app-layout>
