@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head', ['title' => $title])
    </head>
    <body class="min-h-screen bg-[#e9efec] text-[#22332f] antialiased dark:bg-[#0a141a] dark:text-slate-100">
        <div class="relative flex min-h-svh items-center justify-center overflow-hidden px-4 py-10 sm:px-6">
            <div class="pointer-events-none absolute inset-0" aria-hidden="true">
                <div class="absolute -left-24 top-[-10rem] h-96 w-96 rounded-full bg-emerald-400/20 blur-[90px]"></div>
                <div class="absolute -right-24 bottom-[-12rem] h-[28rem] w-[28rem] rounded-full bg-cyan-400/15 blur-[100px]"></div>
                <div class="absolute inset-0 bg-[radial-gradient(rgba(15,118,110,0.20)_1px,transparent_1px)] [background-size:26px_26px] opacity-20 [mask-image:radial-gradient(ellipse_65%_60%_at_50%_45%,#000_10%,transparent_80%)]"></div>
            </div>

            <div class="relative z-10 w-full max-w-md">
                <a href="{{ route('home') }}" wire:navigate class="mx-auto mb-6 flex w-fit items-center gap-3 rounded-2xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/50">
                    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-[#12b3a1] via-[#0e9384] to-[#0b6f65] text-sm font-black tracking-widest text-white shadow-lg shadow-emerald-950/25 ring-1 ring-white/30">
                        Rx
                    </span>
                    <span>
                        <span class="block text-lg font-black leading-none tracking-tight text-slate-900 dark:text-white">FarmaERP</span>
                        <span class="mt-1 block text-[11px] font-medium text-slate-500 dark:text-slate-400">Gestión farmacéutica</span>
                    </span>
                </a>

                <main class="rounded-3xl border border-white/70 bg-white/85 p-6 shadow-2xl shadow-teal-950/10 backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/80 dark:shadow-black/30 sm:p-8">
                    {{ $slot }}
                </main>

                <p class="mt-6 text-center text-[11px] font-medium text-slate-500 dark:text-slate-400">
                    &copy; {{ date('Y') }} FarmaERP &middot; Acceso seguro para personal autorizado
                </p>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
