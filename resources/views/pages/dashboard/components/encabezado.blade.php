@php
    $usuarioDashboard = auth()->user();
    $nombreUsuario = \Illuminate\Support\Str::of((string) ($usuarioDashboard?->name ?? 'equipo'))->trim()->explode(' ')->first();
    $horaActual = (int) now()->format('G');
    $saludo = $horaActual < 12 ? 'Buenos días' : ($horaActual < 19 ? 'Buenas tardes' : 'Buenas noches');
    $fechaLarga = ucfirst(now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY'));
    $puedeVerReportes = (bool) ($usuarioDashboard?->puedeVerModulo('Reportes') ?? false);
@endphp

<section class="dashboard-hero shrink-0 relative overflow-hidden rounded-3xl border border-white/20 bg-gradient-to-br from-[#0b3b35] via-[#0e5f56] to-[#0e9384] p-5 shadow-2xl shadow-teal-950/20 sm:p-6" aria-label="Bienvenida al tablero">
    <div class="dashboard-hero-orb dashboard-hero-orb--a" aria-hidden="true"></div>
    <div class="dashboard-hero-orb dashboard-hero-orb--b" aria-hidden="true"></div>
    <div class="dashboard-hero-shine" aria-hidden="true"></div>

    <div class="relative z-10 flex flex-wrap items-start justify-between gap-5">
        <div class="flex min-w-0 items-start gap-3.5">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-sm">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 20.25h16.5M5.25 20.25V9.75m4.5 10.5V9.75m4.5 10.5V9.75m4.5 10.5V9.75M3 9.75l9-6 9 6H3z"/>
                </svg>
            </span>

            <div class="min-w-0">
                <h1 class="text-lg font-black leading-tight tracking-tight text-white sm:text-xl">
                    {{ $saludo }}, {{ $nombreUsuario }}
                </h1>
                <p class="mt-1 max-w-2xl text-xs font-medium leading-relaxed text-emerald-50/85 sm:text-sm">
                    Este es el pulso operativo de
                    <span class="font-bold text-white">{{ $sucursalDashboard?->nombre_sucursal ?? 'todas las sucursales' }}</span>
                    el {{ $fechaLarga }}.
                </p>
                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-bold text-white backdrop-blur-sm">
                        <span class="dashboard-live-dot h-1.5 w-1.5 rounded-full bg-emerald-300" aria-hidden="true"></span>
                        Información del día
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-black/10 px-2.5 py-1 text-[11px] font-medium text-emerald-50/90 backdrop-blur-sm">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Actualizado a las {{ now()->format('H:i') }}
                    </span>
                </div>
            </div>
        </div>

        @if($puedeVerReportes)
            <a href="{{ route('reportes.index') }}" wire:navigate class="dashboard-hero-cta group inline-flex shrink-0 items-center gap-2 rounded-xl border border-white/25 bg-white/15 px-3.5 py-2.5 text-xs font-bold text-white shadow-lg shadow-teal-950/10 backdrop-blur-sm transition hover:-translate-y-0.5 hover:bg-white/25 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 13.5V19a1 1 0 001 1h3.5M3 13.5V5a1 1 0 011-1h3.5M3 13.5h18M21 13.5V5a1 1 0 00-1-1h-3.5M21 13.5V19a1 1 0 01-1 1h-3.5M7.5 16.5v-2m4.5 2v-5m4.5 5v-3.5"/>
                </svg>
                Ver reportes
                <svg class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        @endif
    </div>
</section>
