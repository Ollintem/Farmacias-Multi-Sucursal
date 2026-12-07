@props([
    'variant' => 'success',
    'label' => null,
    'dot' => true,
    'uppercase' => false,
    'size' => 'sm',
])

@php
    $styles = [
        'success' => [
            'pill' => 'border-emerald-400/30 bg-emerald-500/12 text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-300',
            'dot' => 'bg-emerald-500 dark:bg-emerald-400',
        ],
        'danger' => [
            'pill' => 'border-rose-400/35 bg-rose-500/10 text-rose-700 dark:border-rose-400/30 dark:bg-rose-400/10 dark:text-rose-300',
            'dot' => 'bg-rose-500 dark:bg-rose-400',
        ],
        'warning' => [
            'pill' => 'border-amber-400/40 bg-amber-500/10 text-amber-700 dark:border-amber-400/35 dark:bg-amber-400/10 dark:text-amber-300',
            'dot' => 'bg-amber-500 dark:bg-amber-400',
        ],
        'info' => [
            'pill' => 'border-sky-400/35 bg-sky-500/10 text-sky-700 dark:border-sky-400/30 dark:bg-sky-400/10 dark:text-sky-300',
            'dot' => 'bg-sky-500 dark:bg-sky-400',
        ],
        'neutral' => [
            'pill' => 'border-slate-400/35 bg-slate-500/8 text-slate-600 dark:border-slate-400/30 dark:bg-slate-400/10 dark:text-slate-300',
            'dot' => 'bg-slate-400 dark:bg-slate-500',
        ],
        'primary' => [
            'pill' => 'border-teal-400/35 bg-teal-500/10 text-teal-700 dark:border-teal-400/30 dark:bg-teal-400/10 dark:text-teal-300',
            'dot' => 'bg-teal-500 dark:bg-teal-400',
        ],
    ];

    $style = $styles[$variant] ?? $styles['success'];
    $padding = $size === 'xs' ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-1 text-[11px]';
    $tracking = $uppercase ? 'uppercase tracking-[0.08em]' : 'tracking-normal';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border font-bold leading-none {$padding} {$tracking} {$style['pill']}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $style['dot'] }}" aria-hidden="true"></span>
    @endif

    {{ $label ?? $slot }}
</span>
