{{-- Acciones de una fila: íconos en línea con mouse; en táctil, un botón «⋯»
     que las abre con su texto. Cada acción lleva <span class="row-action-label">. --}}
<div {{ $attributes->merge(['class' => 'row-menu relative z-10 flex-shrink-0']) }}
     x-data="{ open: false }" :class="open && '!z-40'" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
    <button type="button" data-no-spinner="true" x-on:click="open = ! open" :aria-expanded="open" aria-label="Acciones"
        class="row-menu-toggle w-11 h-11 -mr-2 items-center justify-center rounded-xl text-[#878787] active:bg-[#efeded] dark:active:bg-white/10">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
    </button>
    <div class="row-actions flex items-center gap-0.5" :class="open && 'is-open'">
        {{ $slot }}
    </div>
</div>
