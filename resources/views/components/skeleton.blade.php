@props([
    'class' => '',
])

<span aria-hidden="true" {{ $attributes->class(['skeleton-block', 'block', 'shrink-0', $class]) }}></span>
