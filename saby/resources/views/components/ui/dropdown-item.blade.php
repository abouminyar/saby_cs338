@props(['variant' => 'default', 'href' => null, 'type' => 'button'])
@php $classes = 'relative flex w-full cursor-default items-center gap-2 rounded-sm px-2 py-1.5 text-sm outline-hidden select-none hover:bg-accent hover:text-accent-foreground focus-visible:bg-accent [&_svg:not([class*=size-])]:size-4 [&_svg]:text-muted-foreground '.($variant === 'destructive' ? 'text-destructive hover:bg-destructive/10 [&_svg]:!text-destructive' : ''); @endphp
@if ($href)
    <a href="{{ $href }}" role="menuitem" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" role="menuitem" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
