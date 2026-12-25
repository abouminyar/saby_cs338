@props(['variant' => 'default', 'icon' => null, 'title' => null, 'role' => 'alert'])
@php
    $variants = [
        'default' => 'bg-card text-card-foreground',
        'destructive' => 'text-destructive bg-destructive/5 border-destructive/30 [&>svg]:text-current *:data-[slot=alert-description]:text-destructive/90',
        'success' => 'text-success bg-success/5 border-success/30 *:data-[slot=alert-description]:text-success/90',
        'info' => 'bg-info/5 border-info/25 [&>svg]:text-info',
    ];
@endphp
<div role="{{ $role }}" data-slot="alert" {{ $attributes->class('relative w-full rounded-lg border px-4 py-3 text-sm grid has-[>svg]:grid-cols-[calc(var(--spacing)*4)_1fr] grid-cols-[0_1fr] has-[>svg]:gap-x-3 gap-y-0.5 items-start [&>svg]:size-4 [&>svg]:translate-y-0.5 [&>svg]:text-current '.($variants[$variant] ?? $variants['default'])) }}>
    @if ($icon)<x-ui.icon :name="$icon" />@endif
    @if ($title)<div data-slot="alert-title" class="col-start-2 line-clamp-1 min-h-4 font-medium tracking-tight">{{ $title }}</div>@endif
    <div data-slot="alert-description" class="col-start-2 grid justify-items-start gap-1 text-sm [&_p]:leading-relaxed {{ $variant === 'default' || $variant === 'info' ? 'text-muted-foreground' : '' }}">{{ $slot }}</div>
</div>
