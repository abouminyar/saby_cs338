@props(['variant' => 'default'])
@php
    $variants = [
        'default' => 'border-transparent bg-primary text-primary-foreground',
        'secondary' => 'border-transparent bg-secondary text-secondary-foreground',
        'destructive' => 'border-transparent bg-destructive text-white dark:bg-destructive/60',
        'outline' => 'text-foreground',
        'success' => 'border-success/25 bg-success/10 text-success',
        'warning' => 'border-warning/30 bg-warning/10 text-warning',
        'danger' => 'border-destructive/25 bg-destructive/10 text-destructive',
    ];
@endphp
<span data-slot="badge" {{ $attributes->class('inline-flex items-center justify-center rounded-md border px-2 py-0.5 text-xs font-medium w-fit whitespace-nowrap shrink-0 [&>svg]:size-3 gap-1 [&>svg]:pointer-events-none transition-[color,box-shadow] overflow-hidden '.($variants[$variant] ?? $variants['default'])) }}>{{ $slot }}</span>
