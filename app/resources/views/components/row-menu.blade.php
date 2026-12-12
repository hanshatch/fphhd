{{-- Acciones de una fila: íconos en línea con mouse; en táctil, un botón «⋯» que las
     abre con su texto. Cada acción lleva <span class="row-action-label">.
     En táctil el panel es `fixed` y se coloca con la posición del botón: así no lo
     recorta la tarjeta (overflow-hidden) y se abre hacia arriba si abajo no cabe. --}}
<div {{ $attributes->merge(['class' => 'row-menu relative z-10 flex-shrink-0']) }}
     x-data="{
         open: false, style: '',
         toggle() {
             this.open = ! this.open;
             if (! this.open) return;
             this.style = '';
             this.$nextTick(() => {
                 const b = this.$refs.btn.getBoundingClientRect();
                 const h = this.$refs.panel.offsetHeight;
                 // 96px: barra de navegación inferior + margen
                 const up = window.innerHeight - b.bottom - 96 < h && b.top > h + 64;
                 this.style = `top:${Math.round(up ? b.top - h - 4 : b.bottom + 4)}px;right:${Math.round(window.innerWidth - b.right)}px`;
             });
         },
     }"
     :class="open && '!z-40'"
     x-on:click.outside="open = false" x-on:keydown.escape="open = false" x-on:scroll.window.passive="open = false">
    <button type="button" x-ref="btn" data-no-spinner="true" x-on:click="toggle()" :aria-expanded="open" aria-label="Acciones"
        class="row-menu-toggle w-11 h-11 -mr-2 items-center justify-center rounded-xl text-[#878787] active:bg-[#efeded] dark:active:bg-white/10">
        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
    </button>
    <div x-ref="panel" class="row-actions flex items-center gap-0.5" :class="open && 'is-open'"
         :style="open ? (style || 'visibility:hidden') : ''">
        {{ $slot }}
    </div>
</div>
