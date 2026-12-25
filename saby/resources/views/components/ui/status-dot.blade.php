@props(['tone' => 'success', 'pulse' => false])
@php $tones = ['success' => 'bg-success', 'danger' => 'bg-destructive', 'muted' => 'bg-muted-foreground/50', 'warning' => 'bg-warning', 'info' => 'bg-info']; @endphp
<span {{ $attributes->class('relative inline-flex size-2') }}>
    @if ($pulse)<span class="{{ $tones[$tone] ?? '' }} absolute inline-flex size-full animate-ping rounded-full opacity-60"></span>@endif
    <span class="{{ $tones[$tone] ?? '' }} relative inline-flex size-2 rounded-full"></span>
</span>
