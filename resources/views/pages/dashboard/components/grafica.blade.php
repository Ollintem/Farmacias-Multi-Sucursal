@php
    $ventasHoy = $reporteHoy['ventas'];
    $totalesHoy = $reporteHoy['totales'];
    $cantidadVentas = (int) $totalesHoy['cantidad'];
    $totalHoy = (float) $totalesHoy['total'];
    $descuentoHoy = (float) ($totalesHoy['descuento'] ?? 0);
    $ventaMasAlta = (float) ($ventasHoy->max('total') ?? 0);

    $horasAgrupadas = $ventasHoy
        ->groupBy(fn ($venta): string => $venta->creado_en?->format('H') ?? '00')
        ->sortKeys();

    if ($horasAgrupadas->isNotEmpty()) {
        $primeraHora = max(0, min(8, (int) $horasAgrupadas->keys()->first()));
        $ultimaHora = min(23, max(21, (int) $horasAgrupadas->keys()->last()));

        $porHora = collect(range($primeraHora, $ultimaHora))
            ->map(function (int $hora) use ($horasAgrupadas): array {
                $clave = str_pad((string) $hora, 2, '0', STR_PAD_LEFT);
                $grupo = $horasAgrupadas->get($clave, collect());

                return [
                    'hora' => $clave,
                    'total' => round((float) $grupo->sum(fn ($venta): float => (float) $venta->total), 2),
                    'cantidad' => $grupo->count(),
                ];
            })
            ->values();
    } else {
        $porHora = collect();
    }

    $maxHora = max(1.0, (float) ($porHora->max('total') ?? 0));
    $horaPico = $porHora->sortByDesc('total')->first();

    $metodosPago = collect($totalesHoy['por_metodo'] ?? [])
        ->sortByDesc(fn (array $metodo): float => (float) $metodo['total'])
        ->values();

    $coloresMetodos = ['#0e9384', '#38bdf8', '#8b5cf6', '#f59e0b', '#ec4899', '#22c55e', '#f97316'];

    $segmentosDonut = [];
    $acumulado = 0.0;

    foreach ($metodosPago as $indice => $metodo) {
        $porcentaje = $totalHoy > 0 ? ((float) $metodo['total'] / $totalHoy) * 100 : 0.0;
        $inicio = $acumulado;
        $fin = $indice === $metodosPago->count() - 1
            ? 100.0
            : min(100.0, $acumulado + $porcentaje);

        if ($fin > $inicio) {
            $segmentosDonut[] = $coloresMetodos[$indice % count($coloresMetodos)].' '
                .number_format($inicio, 2, '.', '').'% '
                .number_format($fin, 2, '.', '').'%';
        }

        $acumulado = $fin;
    }

    $gradienteDonut = $segmentosDonut !== []
        ? 'conic-gradient('.implode(', ', $segmentosDonut).')'
        : 'conic-gradient(#e2e8f0 0% 100%)';

    $puedeIrPos = (bool) (auth()->user()?->puedeVerModulo('Punto de venta') ?? false);
@endphp

<section class="module-card pos-glass-highlight !border-white/50 !bg-white/70 p-4 shadow-xl shadow-teal-900/5 backdrop-blur-xl supports-[backdrop-filter]:!bg-white/60 dark:!border-white/10 dark:!bg-slate-800/60 sm:p-5" aria-label="Ventas de hoy">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/20">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 19V5m0 14h16M8 16v-4m4 4V8m4 8v-6"/>
                </svg>
            </span>
            <div>
                <h2 class="text-sm font-black tracking-tight text-slate-800 dark:text-white">Ventas de hoy</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ $reporteHoy['etiqueta'] }} ·
                    {{ $sucursalDashboard?->nombre_sucursal ?? 'Todas las sucursales' }}
                </p>
            </div>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
            Jornada de {{ str_pad((string) ($porHora->first()['hora'] ?? '08'), 2, '0', STR_PAD_LEFT) }}:00 a {{ str_pad((string) ($porHora->last()['hora'] ?? '21'), 2, '0', STR_PAD_LEFT) }}:00
        </span>
    </header>

    @if($cantidadVentas > 0)
        <div class="mt-5 grid gap-4 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)]">
            <div class="rounded-2xl border border-slate-200/80 bg-white/70 p-4 dark:border-slate-700/80 dark:bg-slate-900/30">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-black text-slate-700 dark:text-slate-200">Ingresos por hora</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Cada barra es el monto vendido en esa hora.</p>
                    </div>
                    <span class="hidden rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold text-slate-500 dark:bg-slate-800 dark:text-slate-400 sm:inline-flex">
                        Montos en MXN
                    </span>
                </div>

                <div class="relative mt-5 h-48 sm:h-52">
                    <div class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between" aria-hidden="true">
                        @for($linea = 0; $linea < 5; $linea++)
                            <span class="block border-t border-dashed border-slate-200/80 dark:border-slate-700/70"></span>
                        @endfor
                    </div>

                    <div class="relative z-10 flex h-full items-end gap-1 sm:gap-1.5">
                        @foreach($porHora as $hora)
                            @php($altura = max(4, (int) round(($hora['total'] / $maxHora) * 100)))
                            <div class="group flex h-full min-w-0 flex-1 flex-col justify-end">
                                <div class="relative flex w-full flex-1 items-end">
                                    <div @class([
                                        'dashboard-bar relative w-full rounded-t-lg shadow-sm transition duration-200',
                                        'bg-gradient-to-t from-[#0e9384] via-[#14a394] to-[#5eead4] group-hover:from-[#0b7a6d] group-hover:to-[#99f6e4] group-hover:shadow-md' => $hora['total'] > 0,
                                        'bg-slate-200/80 dark:bg-slate-700/60' => $hora['total'] <= 0,
                                    ])
                                        style="height: {{ $altura }}%; --dashboard-delay: {{ $loop->index * 40 }}ms"
                                        title="{{ $hora['hora'] }}:00 · {{ $hora['cantidad'] }} {{ $hora['cantidad'] === 1 ? 'venta' : 'ventas' }} · ${{ number_format($hora['total'], 2) }}">
                                        <span class="pointer-events-none absolute -top-10 left-1/2 z-20 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2 py-1 text-[10px] font-bold text-white opacity-0 shadow-lg transition-opacity duration-200 group-hover:block group-hover:opacity-100 dark:bg-white dark:text-slate-900">
                                            ${{ number_format($hora['total'], 2) }} · {{ $hora['cantidad'] }} {{ $hora['cantidad'] === 1 ? 'venta' : 'ventas' }}
                                        </span>
                                    </div>
                                </div>
                                <span class="mt-1.5 block text-center text-[9px] font-bold tabular-nums text-slate-400 dark:text-slate-500 sm:text-[10px]">
                                    {{ $hora['hora'] }}h
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-4 grid gap-2 sm:grid-cols-3">
                    <div class="flex items-center gap-2 rounded-xl border border-emerald-100 bg-emerald-50/70 px-2.5 py-2 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[9px] font-black uppercase tracking-widest text-emerald-700/75 dark:text-emerald-300/75">Hora pico</span>
                            <span class="block truncate text-xs font-black text-slate-800 dark:text-white">{{ $horaPico['hora'] ?? '—' }}:00 h</span>
                            <span class="block truncate text-[10px] font-bold text-emerald-700/80 dark:text-emerald-300/80">${{ number_format((float) ($horaPico['total'] ?? 0), 2) }}</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 rounded-xl border border-sky-100 bg-sky-50/70 px-2.5 py-2 dark:border-sky-500/20 dark:bg-sky-500/10">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[9px] font-black uppercase tracking-widest text-sky-700/75 dark:text-sky-300/75">Descuentos</span>
                            <span class="block truncate text-xs font-black text-slate-800 dark:text-white">${{ number_format($descuentoHoy, 2) }}</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2 rounded-xl border border-amber-100 bg-amber-50/70 px-2.5 py-2 dark:border-amber-500/20 dark:bg-amber-500/10">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[9px] font-black uppercase tracking-widest text-amber-700/75 dark:text-amber-300/75">Venta más alta</span>
                            <span class="block truncate text-xs font-black text-slate-800 dark:text-white">${{ number_format($ventaMasAlta, 2) }}</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white/70 p-4 dark:border-slate-700/80 dark:bg-slate-900/30">
                <div>
                    <p class="text-xs font-black text-slate-700 dark:text-slate-200">Métodos de pago</p>
                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Cómo se cobraron las ventas de hoy.</p>
                </div>

                <div class="mt-5 flex flex-col items-center gap-4 sm:flex-row lg:flex-col">
                    <div class="relative grid shrink-0 place-items-center" role="img" aria-label="Distribución de ventas por método de pago">
                        <div class="dashboard-donut h-32 w-32 rounded-full shadow-inner" style="background: {{ $gradienteDonut }}"></div>
                        <div class="pointer-events-none absolute grid h-[5.5rem] w-[5.5rem] place-items-center rounded-full bg-white text-center shadow-sm ring-1 ring-slate-100 dark:bg-slate-800 dark:ring-slate-700">
                            <span>
                                <span class="block text-lg font-black leading-none text-slate-900 dark:text-white">{{ $metodosPago->count() }}</span>
                                <span class="mt-1 block text-[9px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">{{ $metodosPago->count() === 1 ? 'método' : 'métodos' }}</span>
                            </span>
                        </div>
                    </div>

                    <ul class="w-full min-w-0 divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($metodosPago as $indice => $metodo)
                            @php($porcentaje = $totalHoy > 0 ? ((float) $metodo['total'] / $totalHoy) * 100 : 0)
                            <li class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full ring-2 ring-white dark:ring-slate-800" style="background: {{ $coloresMetodos[$indice % count($coloresMetodos)] }}" aria-hidden="true"></span>
                                    <span class="truncate text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                        {{ \Illuminate\Support\Str::of((string) $metodo['metodo'])->replace('_', ' ')->lower()->ucfirst() }}
                                    </span>
                                </span>
                                <span class="shrink-0 text-right">
                                    <span class="block text-[11px] font-black tabular-nums text-slate-900 dark:text-white">${{ number_format((float) $metodo['total'], 2) }}</span>
                                    <span class="block text-[10px] font-medium text-slate-400 dark:text-slate-500">
                                        {{ number_format($porcentaje, $porcentaje < 10 ? 1 : 0) }}% · {{ $metodo['cantidad'] }} {{ $metodo['cantidad'] === 1 ? 'venta' : 'ventas' }}
                                    </span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @else
        <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-200 bg-white/50 px-4 py-10 text-center dark:border-slate-700 dark:bg-slate-900/20">
            <span class="grid h-12 w-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                </svg>
            </span>
            <p class="mt-3 text-sm font-black text-slate-700 dark:text-slate-200">Aún no hay ventas registradas hoy</p>
            <p class="mt-1 max-w-sm text-xs font-medium leading-relaxed text-slate-500 dark:text-slate-400">
                La gráfica y los métodos de pago se mostrarán automáticamente cuando se registre la primera venta en {{ $sucursalDashboard?->nombre_sucursal ?? 'la sucursal' }}.
            </p>
            @if($puedeIrPos)
                <a href="{{ route('punto-venta.index') }}" wire:navigate class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#0e9384] px-3 py-2 text-xs font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#0c7569]">
                    Abrir punto de venta
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                </a>
            @endif
        </div>
    @endif
</section>
