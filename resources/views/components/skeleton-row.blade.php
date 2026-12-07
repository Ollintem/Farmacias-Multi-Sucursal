@props([
    'class' => '',
])

<div {{ $attributes->class(['skeleton-row', 'w-full', $class]) }}>
    <x-skeleton class="h-4 w-3/5" />
    <x-skeleton class="mt-2 h-3 w-4/5" />
    <x-skeleton class="mt-3 h-3 w-1/3" />
</div>
