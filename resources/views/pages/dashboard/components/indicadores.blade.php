@php
    $totalesHoy = $reporteHoy['totales'];
    $cantidadVentas = (int) $totalesHoy['cantidad'];
    $totalHoy = (float) $totalesHoy['total'];
    $unidadesHoy = (int) $totalesHoy['unidades'];
    $ticketPromedio = $cantidadVentas > 0 ? $totalHoy / $cantidadVentas : 0.0;
    $ticketMasAlto = (float) ($reporteHoy['ventas']->max('total') ?? 0);
    $metodosPago = collect($totalesHoy['por_metodo'] ?? []);
    $unidadesPorTicket = $cantidadVentas > 0 ? $unidadesHoy / $cantidadVentas : 0.0;
    $cantidadMetodos = $metodosPago->count();

    $indicadores = [
        [
            'etiqueta' => 'Total vendido',
            'valor' => '$'.number_format($totalHoy, 2),
            'detalle' => $cantidadVentas > 0
                ? ($cantidadVentas === 1 ? '1 venta completada' : number_format($cantidadVentas).' ventas completadas')
                : 'Aún sin ventas registradas',
            'icono' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'iconoClase' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
            'barraClase' => 'from-emerald-400 to-teal-500',
            'brilloClase' => 'bg-emerald-400/15',
        ],
        [
            'etiqueta' => 'Ventas registradas',
            'valor' => number_format($cantidadVentas),
            'detalle' => $cantidadMetodos > 0
                ? ($cantidadMetodos === 1 ? '1 método de pago utilizado' : $cantidadMetodos.' métodos de pago utilizados')
                : 'Sin tickets emitidos hoy',
            'icono' => 'M9 12h6m-6 4h6M7 4.5A1.5 1.5 0 018.5 3h7A1.5 1.5 0 0117 4.5V19a1.5 1.5 0 01-1.5 1.5h-7A1.5 1.5 0 017 19V4.5zM9.75 7.5h4.5',
            'iconoClase' => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
            'barraClase' => 'from-sky-400 to-cyan-500',
            'brilloClase' => 'bg-sky-400/15',
        ],
        [
            'etiqueta' => 'Unidades vendidas',
            'valor' => number_format($unidadesHoy),
            'detalle' => $cantidadVentas > 0
                ? number_format($unidadesPorTicket, 1).' unidades por ticket'
                : 'Sin productos vendidos hoy',
            'icono' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M12 11.25l3.75-3.75M12 11.25L8.25 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
            'iconoClase' => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
            'barraClase' => 'from-violet-400 to-indigo-500',
            'brilloClase' => 'bg-violet-400/15',
        ],
        [
            'etiqueta' => 'Ticket promedio',
            'valor' => '$'.number_format($ticketPromedio, 2),
            'detalle' => $ticketMasAlto > 0
                ? 'Ticket más alto: $'.number_format($ticketMasAlto, 2)
                : 'Se calculará con la primera venta',
            'icono' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
            'iconoClase' => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
            'barraClase' => 'from-amber-400 to-orange-500',
            'brilloClase' => 'bg-amber-400/15',
        ],
    ];
@endphp

<section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicadores principales del día">
    @foreach($indicadores as $indicador)
        <article class="dashboard-kpi pos-card-animate group relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 p-4 shadow-lg shadow-teal-950/[0.04] backdrop-blur-xl transition duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-teal-950/[0.08] supports-[backdrop-filter]:bg-white/70 dark:border-white/10 dark:bg-slate-800/70 dark:shadow-black/20 sm:p-5"
            style="animation-delay: {{ $loop->index * 70 }}ms">
            <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full {{ $indicador['brilloClase'] }} blur-2xl" aria-hidden="true"></div>

            <div class="relative flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-black uppercase tracking-[0.14em] text-slate-500 dark:text-slate-400">
                        {{ $indicador['etiqueta'] }}
                    </p>
                    <p class="mt-2 truncate text-[1.45rem] font-black leading-none tracking-tight text-slate-900 tabular-nums dark:text-white sm:text-2xl">
                        {{ $indicador['valor'] }}
                    </p>
                </div>

                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $indicador['iconoClase'] }} ring-1 ring-black/5 transition duration-300 group-hover:scale-110 dark:ring-white/10">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="{{ $indicador['icono'] }}"/>
                    </svg>
                </span>
            </div>

            <p class="relative mt-3 truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">
                {{ $indicador['detalle'] }}
            </p>

            <div class="relative mt-3 h-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700/70">
                <div class="dashboard-kpi-line h-full w-full origin-left rounded-full bg-gradient-to-r {{ $indicador['barraClase'] }}"></div>
            </div>
        </article>
    @endforeach
</section>
