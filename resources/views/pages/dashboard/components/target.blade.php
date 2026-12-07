@php
    $proximosCaducar = $proximosCaducarTodos->take(6);
    $stockBajo = $stockBajoTodos->take(6);

    $totalProximosCaducar = $proximosCaducarTodos->count();
    $totalStockBajo = $stockBajoTodos->count();
    $totalCaducados = $proximosCaducarTodos->where('estado', 'CADUCADO')->count();
    $totalPorCaducar = max(0, $totalProximosCaducar - $totalCaducados);
    $totalAlertas = $totalProximosCaducar + $totalStockBajo;

    $resumenAlertas = [
        [
            'etiqueta' => 'Caducados',
            'valor' => $totalCaducados,
            'detalle' => 'Requieren retiro o merma',
            'clase' => 'border-rose-100 bg-rose-50/80 text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300',
            'punto' => 'bg-rose-500',
        ],
        [
            'etiqueta' => 'Por caducar',
            'valor' => $totalPorCaducar,
            'detalle' => 'Dentro de los próximos 90 días',
            'clase' => 'border-amber-100 bg-amber-50/80 text-amber-700 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
            'punto' => 'bg-amber-500',
        ],
        [
            'etiqueta' => 'Stock bajo',
            'valor' => $totalStockBajo,
            'detalle' => 'En o por debajo del mínimo',
            'clase' => 'border-orange-100 bg-orange-50/80 text-orange-700 dark:border-orange-500/20 dark:bg-orange-500/10 dark:text-orange-300',
            'punto' => 'bg-orange-500',
        ],
    ];
@endphp

<section class="module-card pos-glass-highlight !border-white/50 !bg-white/70 p-4 shadow-xl shadow-teal-900/5 backdrop-blur-xl supports-[backdrop-filter]:!bg-white/60 dark:!border-white/10 dark:!bg-slate-800/60 sm:p-5" aria-label="Inventario que requiere atención">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3.75m0 3.5h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm font-black tracking-tight text-slate-800 dark:text-white">Inventario que requiere atención</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                    Caducidades y stock mínimo · {{ $sucursalDashboard?->nombre_sucursal ?? 'Todas las sucursales' }}
                </p>
            </div>
        </div>

        @if($totalAlertas > 0)
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                <span class="dashboard-live-dot h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                {{ $totalAlertas }} {{ $totalAlertas === 1 ? 'alerta' : 'alertas' }}
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                Sin alertas
            </span>
        @endif
    </header>

    <div class="mt-4 grid gap-2 sm:grid-cols-3">
        @foreach($resumenAlertas as $resumen)
            <div class="pos-card-animate flex items-center gap-3 rounded-xl border px-3 py-2.5 {{ $resumen['clase'] }}" style="animation-delay: {{ $loop->index * 55 }}ms">
                <span class="h-8 w-1 rounded-full {{ $resumen['punto'] }}" aria-hidden="true"></span>
                <span class="min-w-0">
                    <span class="block text-lg font-black leading-none tabular-nums">{{ number_format($resumen['valor']) }}</span>
                    <span class="mt-1 block truncate text-[10px] font-black uppercase tracking-widest">{{ $resumen['etiqueta'] }}</span>
                    <span class="mt-0.5 block truncate text-[10px] font-medium opacity-75">{{ $resumen['detalle'] }}</span>
                </span>
            </div>
        @endforeach
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/70 dark:border-slate-700/80 dark:bg-slate-900/20">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 bg-slate-50/70 px-4 py-3 dark:border-slate-700/80 dark:bg-slate-800/50">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3M4 11h16M5 21h14a1 1 0 001-1V7a1 1 0 00-1-1H5a1 1 0 00-1 1v13a1 1 0 001 1z"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-black text-slate-800 dark:text-white">Próximos a caducar</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Vencidos o dentro de 90 días</p>
                    </div>
                </div>
                <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-black text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">
                    {{ $totalProximosCaducar > 0 ? $proximosCaducar->count().' de '.number_format($totalProximosCaducar) : 'Al día' }}
                </span>
            </div>

            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($proximosCaducar as $fila)
                    @php
                        $dias = $fila['dias_restantes'];
                        $esCaducado = $fila['estado'] === 'CADUCADO';
                        $esUrgente = $dias !== null && $dias <= 30;
                    @endphp
                    <li class="pos-card-animate group flex items-start justify-between gap-3 px-4 py-3 transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/40" style="animation-delay: {{ $loop->index * 55 }}ms">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <span @class([
                                'mt-1 h-8 w-1 shrink-0 rounded-full',
                                'bg-rose-500' => $esCaducado,
                                'bg-amber-500' => ! $esCaducado,
                            ]) aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ $fila['producto']?->nombre_producto ?? 'Producto sin nombre' }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    Lote {{ $fila['folio'] }} · {{ $fila['stock'] }} uds. · {{ $fila['sucursal']?->nombre_sucursal ?? 'Sin sucursal' }}
                                </p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <span @class([
                                'inline-flex rounded-full px-2 py-0.5 text-[10px] font-black',
                                'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' => $esCaducado,
                                'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => ! $esCaducado,
                            ])>
                                {{ $esCaducado ? 'Caducado' : 'Por caducar' }}
                            </span>
                            <p class="mt-1 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                {{ $fila['fecha_caducidad']?->format('d/m/Y') ?? 'Sin fecha' }}
                            </p>
                            @if($dias !== null)
                                <p @class([
                                    'text-[10px] font-medium',
                                    'text-rose-500 dark:text-rose-300' => $esUrgente,
                                    'text-slate-400 dark:text-slate-500' => ! $esUrgente,
                                ])>
                                    {{ $dias < 0 ? 'Vencido hace '.abs($dias).' día(s)' : ($dias === 0 ? 'Caduca hoy' : "En {$dias} día(s)") }}
                                </p>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center">
                        <span class="mx-auto grid h-10 w-10 place-items-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="mt-2 text-xs font-bold text-slate-700 dark:text-slate-200">Sin caducidades próximas</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">No hay lotes vencidos ni por vencer en los próximos 90 días.</p>
                    </li>
                @endforelse
            </ul>

            <div class="border-t border-slate-100 px-4 py-2.5 dark:border-slate-800">
                <a href="{{ route('lotes.index', array_filter(['sucursal' => $sucursalDashboard?->id])) }}" wire:navigate class="group inline-flex items-center gap-1 text-[11px] font-bold text-[#0e9384] transition hover:text-[#0c7569] dark:text-emerald-300 dark:hover:text-emerald-200">
                    Ver lotes y caducidades
                    <svg class="h-3 w-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white/70 dark:border-slate-700/80 dark:bg-slate-900/20">
            <div class="flex items-center justify-between gap-3 border-b border-slate-200/80 bg-slate-50/70 px-4 py-3 dark:border-slate-700/80 dark:bg-slate-800/50">
                <div class="flex items-center gap-2.5">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125zM9 12h6"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-black text-slate-800 dark:text-white">Stock bajo</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Productos en o por debajo de su mínimo</p>
                    </div>
                </div>
                <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-black text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">
                    {{ $totalStockBajo > 0 ? $stockBajo->count().' de '.number_format($totalStockBajo) : 'Al día' }}
                </span>
            </div>

            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse($stockBajo as $fila)
                    @php
                        $porcentaje = $fila['minimo'] > 0 ? min(100, (int) round(($fila['stock'] / $fila['minimo']) * 100)) : 0;
                        $faltan = max(0, (int) $fila['minimo'] - (int) $fila['stock']);
                    @endphp
                    <li class="pos-card-animate group px-4 py-3 transition-colors hover:bg-slate-50/60 dark:hover:bg-slate-800/40" style="animation-delay: {{ $loop->index * 55 }}ms">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-800 dark:text-slate-100">
                                    {{ $fila['producto']->nombre_producto }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    {{ $fila['presentacion']?->presentacion?->presentacion ?? 'Unidad base' }} · mínimo {{ $fila['minimo'] }} uds.
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-black text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                {{ $fila['stock'] }} uds.
                            </span>
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="dashboard-meter-fill h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: {{ max(2, $porcentaje) }}%; --dashboard-delay: {{ $loop->index * 55 }}ms"></div>
                            </div>
                            <span class="shrink-0 text-[10px] font-bold tabular-nums text-amber-700/80 dark:text-amber-300/80">
                                {{ $faltan > 0 ? 'Faltan '.$faltan : 'En el mínimo' }}
                            </span>
                        </div>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center">
                        <span class="mx-auto grid h-10 w-10 place-items-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <p class="mt-2 text-xs font-bold text-slate-700 dark:text-slate-200">Inventario en orden</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Ningún producto está por debajo de su stock mínimo.</p>
                    </li>
                @endforelse
            </ul>

            <div class="border-t border-slate-100 px-4 py-2.5 dark:border-slate-800">
                <a href="{{ route('inventario.stock', array_filter(['sucursal' => $sucursalDashboard?->id])) }}" wire:navigate class="group inline-flex items-center gap-1 text-[11px] font-bold text-[#0e9384] transition hover:text-[#0c7569] dark:text-emerald-300 dark:hover:text-emerald-200">
                    Ver inventario
                    <svg class="h-3 w-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</section>
