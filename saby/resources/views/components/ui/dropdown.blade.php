@props(['align' => 'end', 'width' => 'min-w-56', 'side' => 'bottom'])
@php
    $position = ($side === 'top' ? 'bottom-full mb-2 ' : 'top-full mt-2 ').($align === 'start' ? 'start-0' : 'end-0');
@endphp
<div x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false" {{ $attributes->class('relative') }}>
    <div @click="open = !open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.opacity.scale.95.duration.100ms
         class="bg-popover text-popover-foreground absolute z-50 {{ $position }} {{ $width }} overflow-hidden rounded-md border p-1 shadow-md" role="menu" @click="open = false">
        {{ $slot }}
    </div>
</div>
