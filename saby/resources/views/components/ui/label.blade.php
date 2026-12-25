@props(['for' => null, 'required' => false])
<label data-slot="label" @if($for) for="{{ $for }}" @endif {{ $attributes->class('flex items-center gap-1 text-sm leading-none font-medium select-none group-data-[disabled=true]:pointer-events-none group-data-[disabled=true]:opacity-50') }}>{{ $slot }}@if($required)<span class="text-destructive">*</span>@endif</label>
