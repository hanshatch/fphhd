{{-- Tarjeta de un renglón por importar. Recibe $row, $i, $name (prefijo de los campos),
     $account, $categories, $recurrings y $others; usa «showAll» del formulario. --}}
@php
    $dup    = $row['duplicate'];
    $twin   = $row['twin'] ?? null;
    $rec    = $row['recurring'] ?? null;
    $nodt   = $row['undated'] ?? false;
    // Importación de varias cuentas: la salida y la llegada de una misma transferencia
    $pair   = $row['pair'] ?? null;
    $paired = $row['paired'] ?? null;
    $hide   = ($dup && ! ($dup['possible'] ?? false)) || $paired;
@endphp
<x-card class="p-3 {{ $dup ? 'border-amber-300 dark:border-amber-500/40' : ($twin || $pair || $paired ? 'border-blue-300 dark:border-blue-500/40' : '') }}"
        x-data="{
            on: {{ $dup || $nodt || $paired ? 'false' : 'true' }},
            needsDate: {{ $nodt && ! $dup ? 'true' : 'false' }},
            type: '{{ $row['type'] }}',
            counterparty: '{{ $row['counterparty_account_id'] ?? '' }}',
            linked: {{ $rec ? 'true' : 'false' }},
            get isTransfer() { return this.type === 'transfer_out' || this.type === 'transfer_in'; },
            get isIn() { return this.type === 'income' || this.type === 'interest' || this.type === 'transfer_in'; },
            get noCategory() { return this.isTransfer || this.type === 'interest'; },
            get amountClass() { return this.isIn ? 'text-positive' : (this.type === 'transfer_out' ? 'text-[#878787]' : 'text-negative'); },
        }"
        x-bind:class="on || needsDate ? '' : 'opacity-50'"
        x-show="{{ $hide ? 'showAll || on' : 'true' }}">
    @if($twin)
    <input type="hidden" name="{{ $name }}[{{ $i }}][twin_id]" value="{{ $twin['id'] }}" x-bind:disabled="!isTransfer">
    @endif
    @if($rec)
    <input type="hidden" name="{{ $name }}[{{ $i }}][{{ $rec['mode'] === 'apply' ? 'recurring_id' : 'adjust_tx_id' }}]"
           value="{{ $rec['mode'] === 'apply' ? $rec['id'] : $rec['transaction_id'] }}" x-bind:disabled="!linked || isTransfer">
    @endif

    <div class="flex items-start gap-3">
        <label class="flex-shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center -ml-2 -mt-2 cursor-pointer">
            <input type="checkbox" name="{{ $name }}[{{ $i }}][include]" value="1" data-include x-model="on"
                   class="w-5 h-5 rounded border-[#ababab] text-positive focus:ring-[#76a72b]">
        </label>

        <div class="flex-1 min-w-0">
            {{-- Descripción, fecha y monto editables: el lector puede equivocarse --}}
            <div class="flex items-start gap-2">
                <div class="flex-1 min-w-0">
                    <input type="text" name="{{ $name }}[{{ $i }}][description]" value="{{ $row['description'] }}" maxlength="500" required
                        class="w-full rounded-lg border border-transparent hover:border-[#ababab]/40 focus:border-[#ababab]/40 bg-transparent focus:bg-[#efeded]/50 dark:focus:bg-white/5 px-2 py-1 -ml-2 text-sm font-semibold text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b] transition">
                    <div class="flex items-center gap-1.5 flex-wrap mt-0.5">
                        <input type="date" name="{{ $name }}[{{ $i }}][date]" value="{{ $row['date'] }}" max="{{ now()->toDateString() }}"
                            x-bind:required="on" aria-label="Fecha del movimiento"
                            x-on:change="if ($event.target.value && needsDate) { on = true; needsDate = false }"
                            class="rounded-lg border {{ $nodt ? 'border-red-400' : 'border-transparent' }} hover:border-[#ababab]/40 focus:border-[#ababab]/40 bg-transparent px-2 py-0.5 -ml-2 text-xs text-[#878787] dark:text-white/70 focus:outline-none focus:ring-2 focus:ring-[#76a72b] transition">
                        @if($nodt)
                            @if($dup)
                            <span class="text-[11px] font-bold text-negative">Sin fecha</span>
                            @else
                            <span class="text-[11px] font-bold text-negative" x-show="needsDate">Falta la fecha: escríbela y se marca solo</span>
                            @endif
                        @endif
                        @if($twin || $pair)
                            <span class="text-[11px] font-bold text-blue-600 bg-blue-500/10 px-1.5 py-0.5 rounded-full"><svg class="inline-block w-3 h-3 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg> Transferencia</span>
                        @elseif($rec)
                            <span class="text-[11px] font-bold text-positive bg-[#76a72b]/10 px-1.5 py-0.5 rounded-full" x-show="linked">↻ Recurrente</span>
                        @elseif(($row['category_source'] ?? null) === 'memory')
                            <span class="text-[11px] font-bold text-positive bg-[#76a72b]/10 px-1.5 py-0.5 rounded-full" title="Categoría aprendida de tus movimientos anteriores">✓ Aprendida</span>
                        @elseif(($row['category_source'] ?? null) === 'model')
                            <span class="text-[11px] font-bold text-blue-500 bg-blue-500/10 px-1.5 py-0.5 rounded-full" title="Sugerida por el lector de imágenes">Sugerida</span>
                        @endif
                    </div>
                </div>
                <div class="relative flex-shrink-0 w-32">
                    <span class="absolute left-2 top-1/2 -translate-y-1/2 text-sm font-bold" x-bind:class="amountClass" x-text="isIn ? '+$' : '−$'"></span>
                    <input type="text" name="{{ $name }}[{{ $i }}][amount]" value="{{ number_format((float) $row['amount'], 2) }}" inputmode="decimal" data-money required
                        class="w-full rounded-lg border border-transparent hover:border-[#ababab]/40 focus:border-[#ababab]/40 bg-transparent focus:bg-[#efeded]/50 dark:focus:bg-white/5 pl-7 pr-2 py-1 text-sm font-bold tabular-nums text-right focus:outline-none focus:ring-2 focus:ring-[#76a72b] transition"
                        x-bind:class="amountClass">
                </div>
            </div>

            @if($dup)
            <p class="mt-1 text-[11px] text-warn">
                <svg class="inline-block w-3.5 h-3.5 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg> {{ ($dup['possible'] ?? false) ? 'Posible duplicado de' : 'Ya existe' }}: {{ $dup['description'] }} · {{ $dup['account'] }} · {{ $dup['date'] }}
            </p>
            @endif

            @if($twin)
            <p class="mt-1 text-[11px] text-blue-700 dark:text-blue-400" x-show="isTransfer">
                <svg class="inline-block w-3 h-3 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg> El otro lado ya está en {{ $twin['account'] }}: {{ $twin['description'] }} · {{ $twin['date'] }}.
                Se convertirá en transferencia, no se duplica.
            </p>
            @endif

            @if($pair)
            <p class="mt-1 text-[11px] text-blue-700 dark:text-blue-400" x-show="isTransfer">
                Entra a <strong>{{ $pair['account'] }}</strong>: {{ $pair['description'] }} · {{ \Illuminate\Support\Carbon::parse($pair['date'])->translatedFormat('j M Y') }}.
                Se registra una sola transferencia entre tus cuentas.
            </p>
            <p class="mt-1 text-[11px] text-warn" x-show="!isTransfer" x-cloak>
                Si no es transferencia, marca también el abono en {{ $pair['account'] }}.
            </p>
            @endif

            @if($paired)
            <p class="mt-1 text-[11px] text-blue-700 dark:text-blue-400">
                Es la llegada de la transferencia desde <strong>{{ $paired['account'] }}</strong> ({{ $paired['description'] }}):
                se registra allá, una sola vez. Márcalo solo si es un abono distinto.
            </p>
            @endif

            @if($row['source_id'] ?? null)
            <input type="hidden" name="{{ $name }}[{{ $i }}][source_id]" value="{{ $row['source_id'] }}" x-bind:disabled="type !== 'income'">
            <p class="mt-1 text-[11px] text-positive" x-show="type === 'income'">
                Fuente: <strong>{{ $row['source_name'] }}</strong> · aprendida de tus ingresos anteriores
            </p>
            @endif

            @if($rec)
            @php
                $diff = bcsub($row['amount'], $rec['expected'], 2);
                $sign = bccomp($diff, '0', 2) >= 0 ? '+' : '−';
                $abs  = ltrim($diff, '-');
            @endphp
            <div class="mt-1.5 rounded-lg bg-[#76a72b]/5 border border-[#76a72b]/20 px-2.5 py-1.5 text-[11px] text-[#373737] dark:text-white/80 flex items-start gap-2" x-show="!isTransfer">
                <div class="flex-1 min-w-0" x-bind:class="linked ? '' : 'line-through opacity-50'">
                    ↻ <strong>{{ $rec['name'] }}</strong>
                    @if($rec['mode'] === 'apply')
                        · vence {{ $rec['due'] }} · estimado {{ format_currency($rec['expected']) }}
                        ({{ $sign }}{{ format_currency($abs) }}).
                        Se aplicará con el monto real y pasará al siguiente mes.
                    @else
                        · ya aplicado el {{ $rec['due'] }} con {{ format_currency($rec['expected']) }}
                        ({{ $sign }}{{ format_currency($abs) }}).
                        Se ajustará al monto real, no se duplica.
                    @endif
                </div>
                <button type="button" data-no-spinner="true" x-on:click="linked = !linked"
                    class="flex-shrink-0 font-semibold text-[#878787] hover:text-[#373737] dark:hover:text-white underline"
                    x-text="linked ? 'No es este' : 'Ligar'"></button>
            </div>
            @endif

            <div class="grid grid-cols-[auto_1fr] gap-2 mt-2">
                <select name="{{ $name }}[{{ $i }}][type]" x-model="type"
                    class="rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-2 py-2 text-xs text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                    {{-- En tarjeta de crédito, «abono» es el pago que recibe la tarjeta:
                         nombrarlo así evita registrarlo como salida --}}
                    @if($account->isCredit())
                    <option value="expense">Cargo / compra</option>
                    <option value="income">Bonificación / reembolso</option>
                    <option value="transfer_in">Pago a la tarjeta (abono)</option>
                    <option value="transfer_out">Disposición hacia otra cuenta</option>
                    @else
                    <option value="expense">Cargo</option>
                    <option value="income">Abono</option>
                    <option value="interest">Interés / rendimiento</option>
                    <option value="transfer_out">Transferencia enviada</option>
                    <option value="transfer_in">Transferencia recibida</option>
                    @endif
                </select>

                <div class="min-w-0" x-show="!noCategory">
                    <x-category-picker :categories="$categories" :selected="$row['category_id']"
                        name="{{ $name }}[{{ $i }}][category_id]" kind-expr="type"
                        disabled-expr="noCategory"
                        class="!py-2 !px-3 !rounded-lg text-xs min-h-[38px]" />
                </div>

                @if(! $rec && $recurrings->isNotEmpty())
                <div class="col-span-2 min-w-0 flex items-center gap-2" x-show="!noCategory">
                    <span class="text-xs text-[#878787] flex-shrink-0">↻ Recurrente</span>
                    <select name="{{ $name }}[{{ $i }}][recurring_id]" x-bind:disabled="isTransfer"
                        class="w-full min-w-0 rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-2 py-2 text-xs text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                        <option value="">No es un cargo recurrente</option>
                        @foreach($recurrings as $charge)
                        <option value="{{ $charge->id }}" x-show="type === '{{ $charge->type }}'">
                            {{ $charge->name }} · {{ format_currency($charge->amount) }} · vence {{ $charge->next_application_date->translatedFormat('j M') }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="min-w-0 flex items-center gap-2" x-show="isTransfer" x-cloak>
                    <span class="text-xs text-[#878787] flex-shrink-0" x-text="type === 'transfer_out' ? 'Hacia' : '{{ $account->isCredit() ? 'Pagado desde' : 'Desde' }}'"></span>
                    <select name="{{ $name }}[{{ $i }}][counterparty_account_id]" x-model="counterparty"
                        x-bind:disabled="!isTransfer"
                        class="w-full min-w-0 rounded-lg border border-[#ababab]/40 bg-[#efeded]/50 dark:bg-white/5 px-2 py-2 text-xs text-[#373737] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#76a72b]">
                        <option value="">Por conciliar (no sé cuál cuenta)</option>
                        @foreach($others as $other)
                        <option value="{{ $other->id }}">{{ $other->displayLabel() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>
</x-card>
