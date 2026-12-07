@php
    $ultimasVentas = $reporteHoy['ventas']
        ->sortByDesc(fn ($venta) => $venta->creado_en?->getTimestamp() ?? 0)
        ->take(6);

    $totalVentasHoy = (int) $reporteHoy['totales']['cantidad'];
    $puedeVerReportes = (bool) (auth()->user()?->puedeVerModulo('Reportes') ?? false);
    $puedeIrPos = (bool) (auth()->user()?->puedeVerModulo('Punto de venta') ?? false);
@endphp

<section class="module-card pos-glass-highlight flex h-full flex-col !border-white/50 !bg-white/70 p-4 shadow-xl shadow-teal-900/5 backdrop-blur-xl supports-[backdrop-filter]:!bg-white/60 dark:!border-white/10 dark:!bg-slate-800/60 sm:p-5" aria-label="Últimas ventas del día">
    <header class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-100 text-sky-700 ring-1 ring-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/20">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6M7 4.5A1.5 1.5 0 018.5 3h7A1.5 1.5 0 0117 4.5V19a1.5 1.5 0 01-1.5 1.5h-7A1.5 1.5 0 017 19V4.5z"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm font-black tracking-tight text-slate-800 dark:text-white">Últimas ventas</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                    Movimientos más recientes de hoy
                </p>
            </div>
        </div>

        <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-black text-slate-600 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-300 dark:ring-slate-700">
            {{ $ultimasVentas->count() }} de {{ number_format($totalVentasHoy) }}
        </span>
    </header>

    @if($ultimasVentas->isNotEmpty())
        <ul class="mt-4 flex-1 divide-y divide-slate-100 dark:divide-slate-800">
            @foreach($ultimasVentas as $venta)
                <li class="pos-card-animate group flex items-center gap-3 py-3 first:pt-0" style="animation-delay: {{ $loop->index * 55 }}ms">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-500 transition duration-200 group-hover:bg-emerald-100 group-hover:text-emerald-700 dark:bg-slate-800 dark:text-slate-400 dark:group-hover:bg-emerald-500/15 dark:group-hover:text-emerald-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/>
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-xs font-black text-slate-800 dark:text-slate-100">
                                Venta {{ $venta->folio }}
                            </p>
                            <p class="shrink-0 text-xs font-black tabular-nums text-slate-900 dark:text-white">
                                ${{ number_format((float) $venta->total, 2) }}
                            </p>
                        </div>
                        <p class="mt-0.5 truncate text-[10px] font-medium text-slate-500 dark:text-slate-400">
                            {{ $venta->creado_en?->format('H:i') ?? '--:--' }}
                            · {{ \Illuminate\Support\Str::of((string) ($venta->pago?->metodo ?? 'Sin método'))->replace('_', ' ')->lower()->ucfirst() }}
                            @if($sucursalDashboard === null)
                                · {{ $venta->sucursal?->nombre_sucursal ?? 'Sin sucursal' }}
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if($puedeVerReportes)
            <div class="mt-3 border-t border-slate-100 pt-3 dark:border-slate-800">
                <a href="{{ route('reportes.index', array_filter(['tipo' => 'dia', 'fecha' => now()->toDateString(), 'sucursal' => $sucursalDashboard?->id])) }}" wire:navigate class="group inline-flex items-center gap-1 text-[11px] font-bold text-[#0e9384] transition hover:text-[#0c7569] dark:text-emerald-300 dark:hover:text-emerald-200">
                    Ver reporte completo del día
                    <svg class="h-3 w-3 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        @endif
    @else
        <div class="mt-4 flex flex-1 flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/50 px-4 py-6 text-center dark:border-slate-700 dark:bg-slate-900/20">
            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6v6l3 1.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </span>
            <p class="mt-3 text-xs font-black text-slate-700 dark:text-slate-200">Todavía no hay ventas hoy</p>
            <p class="mt-1 text-[11px] font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                Cuando se registre la primera venta aparecerá aquí con su folio y monto.
            </p>
            @if($puedeIrPos)
                <a href="{{ route('punto-venta.index') }}" wire:navigate class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-[#0e9384]/25 bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-[#0c7569] transition hover:bg-emerald-100 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20">
                    Ir a punto de venta
                </a>
            @endif
        </div>
    @endif
</section>
