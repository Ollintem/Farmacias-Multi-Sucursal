@props([
    'type' => 'edit',
    'href' => null,
    'action' => null,
    'method' => 'DELETE',
    'confirm' => null,
    'title' => null,
    'size' => 'md',
])

@php
    $palette = match ($type) {
        'delete', 'cancel' => 'border-rose-400/45 bg-rose-500/10 text-rose-600 hover:border-rose-400/80 hover:bg-rose-500/20 hover:text-rose-700 dark:border-rose-400/35 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:border-rose-300/70 dark:hover:bg-rose-500/20 dark:hover:text-rose-200',
        'warning' => 'border-amber-400/45 bg-amber-500/10 text-amber-600 hover:border-amber-400/80 hover:bg-amber-500/20 hover:text-amber-700 dark:border-amber-400/35 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:border-amber-300/70 dark:hover:bg-amber-500/20 dark:hover:text-amber-200',
        'view', 'info' => 'border-sky-400/45 bg-sky-500/10 text-sky-600 hover:border-sky-400/80 hover:bg-sky-500/20 hover:text-sky-700 dark:border-sky-400/35 dark:bg-sky-500/10 dark:text-sky-300 dark:hover:border-sky-300/70 dark:hover:bg-sky-500/20 dark:hover:text-sky-200',
        'neutral' => 'border-slate-300/70 bg-slate-500/5 text-slate-600 hover:border-slate-400 hover:bg-slate-500/10 hover:text-slate-700 dark:border-slate-500/40 dark:bg-slate-500/10 dark:text-slate-300 dark:hover:border-slate-400 dark:hover:bg-slate-500/20 dark:hover:text-slate-200',
        default => 'border-emerald-400/50 bg-emerald-500/5 text-emerald-600 hover:border-emerald-400/90 hover:bg-emerald-500/15 hover:text-emerald-700 dark:border-emerald-400/40 dark:bg-emerald-400/5 dark:text-emerald-300 dark:hover:border-emerald-300/80 dark:hover:bg-emerald-400/15 dark:hover:text-emerald-200',
    };

    $dimensions = $size === 'xs' ? 'h-7 w-7 rounded-lg' : 'h-8 w-8 rounded-lg';
    $iconSize = $size === 'xs' ? 'h-3.5 w-3.5' : 'h-4 w-4';

    $classes = "inline-grid shrink-0 place-items-center border shadow-sm transition duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/45 focus-visible:ring-offset-0 {$dimensions} {$palette}";

    $icons = [
        'edit' => [
            'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        ],
        'delete' => [
            'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
        ],
        'cancel' => [
            'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        'view' => [
            'M15 12a3 3 0 11-6 0 3 3 0 016 0z',
            'M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
        ],
        'restore' => [
            'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        ],
        'warning' => [
            'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
        ],
        'close' => [
            'M6 18L18 6M6 6l12 12',
        ],
        'add' => [
            'M12 4v16m8-8H4',
        ],
    ];

    $paths = $icons[$type] ?? $icons['edit'];
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        @if ($title) title="{{ $title }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <svg class="{{ $iconSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            @foreach ($paths as $path)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}" />
            @endforeach
        </svg>
    </a>
@elseif ($action)
    <form
        action="{{ $action }}"
        method="POST"
        class="m-0 inline-flex p-0"
        @if ($confirm) onsubmit="return confirm({{ \Illuminate\Support\Js::from($confirm) }})" @endif
    >
        @csrf
        @method($method)
        <button
            type="submit"
            @if ($title) title="{{ $title }}" @endif
            {{ $attributes->merge(['class' => $classes]) }}
        >
            <svg class="{{ $iconSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                @foreach ($paths as $path)
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}" />
                @endforeach
            </svg>
        </button>
    </form>
@else
    <button
        type="button"
        @if ($title) title="{{ $title }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <svg class="{{ $iconSize }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            @foreach ($paths as $path)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}" />
            @endforeach
        </svg>
    </button>
@endif
