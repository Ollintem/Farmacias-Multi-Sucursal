@props([
    'class' => '',
])

<div {{ $attributes->class(['skeleton-card', 'rounded-2xl', 'border', 'border-slate-200', 'bg-white', 'p-4', 'shadow-sm', 'dark:border-slate-700', 'dark:bg-slate-800', $class]) }}>
    <div class="flex items-center gap-3">
        <x-skeleton class="h-12 w-12 rounded-xl" />
        <div class="min-w-0 flex-1 space-y-2">
            <x-skeleton class="h-4 w-4/5" />
            <x-skeleton class="h-3 w-2/5" />
        </div>
        <x-skeleton class="h-8 w-16 rounded-full" />
    </div>
    <div class="mt-4 flex items-center justify-between gap-3">
        <x-skeleton class="h-6 w-24 rounded-full" />
        <x-skeleton class="h-9 w-20 rounded-lg" />
    </div>
</div>
