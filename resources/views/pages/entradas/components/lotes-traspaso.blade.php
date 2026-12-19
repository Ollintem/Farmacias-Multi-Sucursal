<div class="mt-8" x-data="traspasoLotes()">
    <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-lg font-bold">Lotes a traspasar</h2>
            <p class="mt-1 text-sm theme-subtle">Stock disponible en {{ $nombreOrigenLotes }}. <span x-text="totalUnidades()"></span></p>
        </div>
        <button type="button" @click="abrirModal()" @disabled(! $mostrarLotes) class="theme-button theme-button-secondary">Agregar lotes</button>
    </div>

    @error('lotes')
        <span class="mt-2 block text-sm text-red-500">{{ $message }}</span>
    @enderror

    @if(! $mostrarLotes)
        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-sm text-slate-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-slate-200">
            Selecciona primero la sucursal {{ $fijaEsDestino ? 'origen' : 'destino' }} para elegir los lotes disponibles.
        </p>
    @elseif(($lotesDisponibles ?? collect())->isEmpty())
        <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-sm text-slate-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-slate-200">
            No hay lotes disponibles para traspasar: todos están sin existencias o caducados.
        </p>
    @else
        <div class="mt-4 flex flex-col gap-3">
            <template x-for="(row, index) in rows" :key="row.key">
                <div class="grid gap-3 md:grid-cols-[1fr_160px_44px] md:items-start">
                    <div>
                        <label class="mb-2 block text-sm font-medium">Lote</label>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" x-text="etiquetaDe(row.lote)"></div>
                        <input type="hidden" :name="`lotes[${index}][lote]`" :value="row.lote">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium">Cantidad</label>
                        <input type="number" min="1" :max="stockDe(row.lote) || null" :name="`lotes[${index}][cantidad]`" x-model.number="row.cantidad" class="theme-input" required>
                        <p class="mt-1 text-xs theme-subtle" x-text="row.lote !== '' ? `Disponibles: ${stockDe(row.lote)} uds.` : ''"></p>
                    </div>
                    <div class="md:pt-9">
                        <button type="button" @click="eliminar(index)" class="theme-button theme-button-secondary w-11 px-0" aria-label="Quitar lote">×</button>
                    </div>
                </div>
            </template>

            <div x-show="rows.length === 0" class="rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm theme-subtle dark:border-slate-700">
                Aún no has agregado lotes. Usa el botón «Agregar lotes» para elegir los productos disponibles en {{ $nombreOrigenLotes }}.
            </div>
        </div>
    @endif

    @if($mostrarLotes)
        <div x-show="modalAbierto" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="entradas-modal-shift fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;">
            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" @click="cerrarModal()"></div>
            <div x-show="modalAbierto" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95" class="relative flex max-h-[85vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-800" @click.stop @keydown.escape.window="cerrarModal()">
                <header class="flex items-center justify-between border-b border-slate-200 bg-slate-50/70 px-5 py-4 dark:border-slate-700 dark:bg-slate-900/40">
                    <div class="flex items-center gap-3">
                        <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0l-2 5a2 2 0 01-2 1.5H8a2 2 0 01-2-1.5l-2-5"/></svg></span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Lotes disponibles</h3>
                            <p class="theme-subtle text-xs">{{ ($lotesDisponibles ?? collect())->count() }} lote(s) · {{ $nombreOrigenLotes }}</p>
                        </div>
                    </div>
                    <button type="button" @click="cerrarModal()" class="grid h-8 w-8 place-items-center rounded-full border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </header>

                <div class="flex flex-1 flex-col overflow-hidden" x-data="buscadorTabla()" x-effect="filtrar($el)">
                    <div class="entradas-toolbar !py-2 !px-3 border-b border-slate-100 bg-slate-50/60 dark:border-slate-800 dark:bg-slate-900/40">
                        <div class="flex w-full items-center gap-2">
                            <input type="search" placeholder="Buscar código o nombre…" class="theme-input w-full sm:w-72" aria-label="Buscar producto" @input.debounce.200ms="texto = $event.target.value" @keydown.enter.prevent>
                        </div>
                    </div>

                    <div class="entradas-tabla-wrap !max-h-none !rounded-none !border-0 flex-1 min-h-0 overflow-auto">
                        <table class="entradas-tabla !min-w-[860px]">
                            <thead>
                                <tr>
                                    <th class="!py-3.5">Producto</th>
                                    <th class="!py-3.5">Lote</th>
                                    <th class="!py-3.5">Caducidad</th>
                                    <th class="!py-3.5 text-right">Stock</th>
                                    <th class="!py-3.5 text-center">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(($lotesDisponibles ?? collect()) as $lote)
                                    @php
                                        $productoLote = $lote->producto;
                                        $fechaLote = $lote->fecha_de_caducidad ?? $lote->fecha_caducidad;
                                        $stockLote = (int) ($lote->inventarios->firstWhere('id_sucursal', $origenLotesId)?->stock ?? 0);
                                    @endphp
                                    <tr data-buscar="{{ $lote->folio }} {{ $productoLote?->nombre_producto }} {{ $productoLote?->codigo_barras }}">
                                        <td class="!py-4">
                                            <div class="flex items-center gap-3">
                                                <span class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-sm font-bold text-slate-600 ring-1 ring-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-700 sm:grid">{{ mb_strtoupper(mb_substr($productoLote?->nombre_producto ?? '?', 0, 2)) }}</span>
                                                <div class="min-w-0">
                                                    <span class="block font-medium text-slate-800 dark:text-slate-100">{{ $productoLote?->nombre_producto ?? 'Sin producto' }}</span>
                                                    <span class="block text-xs theme-subtle">{{ $productoLote?->codigo_barras ?? '—' }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="!py-4">
                                            <span class="block font-medium text-slate-700 dark:text-slate-200">{{ $lote->folio }} · {{ $productoLote?->presentacionParaLote()?->presentacion?->presentacion ?? 'Unidad' }}</span>
                                        </td>
                                        <td class="!py-4 text-slate-700 dark:text-slate-200">{{ $fechaLote ? \Carbon\Carbon::parse($fechaLote)->format('Y-m-d') : 'Sin fecha' }}</td>
                                        <td class="!py-4 text-right">
                                            <span class="text-[15px] font-extrabold tabular-nums text-slate-800 dark:text-slate-100">{{ $stockLote }} uds.</span>
                                        </td>
                                        <td class="!py-4 text-center">
                                            <button type="button" @click="agregarLote({{ $lote->id }})" x-bind:disabled="yaAgregado({{ $lote->id }})" x-text="yaAgregado({{ $lote->id }}) ? '✓ Agregado' : 'Agregar'" :class="yaAgregado({{ $lote->id }}) ? 'theme-button-secondary' : 'theme-button-primary'" class="theme-button !min-h-0 !px-3 !py-1.5 !text-xs"></button>
                                        </td>
                                    </tr>
                                @endforeach
                                <tr data-vacio style="display: none;">
                                    <td colspan="5" class="px-4 py-14 text-center">
                                        <div class="mx-auto flex max-w-sm flex-col items-center gap-3">
                                            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800">
                                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 13V7a2 2 0 00-2-2H6a2 2 0 00-2 2v6m16 0a2 2 0 01-2 2H6a2 2 0 01-2-2m16 0l-2 5a2 2 0 01-2 1.5H8a2 2 0 01-2-1.5l-2-5"/></svg>
                                            </span>
                                            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">No se encontraron lotes</p>
                                            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400">Prueba con otro código o nombre.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <footer class="flex items-center justify-end border-t border-slate-200 bg-slate-50/70 px-5 py-3 dark:border-slate-700 dark:bg-slate-900/40">
                    <button type="button" @click="cerrarModal()" class="theme-button theme-button-secondary !min-h-0 !px-4 !py-2 !text-sm">Cerrar</button>
                </footer>
            </div>
        </div>
    @endif
</div>
