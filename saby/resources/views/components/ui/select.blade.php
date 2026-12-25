@props(['name' => null])
<div class="relative">
    <select data-slot="select" @if($name) name="{{ $name }}" id="{{ $attributes->get('id', $name) }}" @endif @if($name && $errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif {{ $attributes->class('border-input dark:bg-input/30 dark:hover:bg-input/50 flex h-9 w-full appearance-none items-center rounded-md border bg-transparent ps-3 pe-9 py-1 text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] aria-invalid:border-destructive aria-invalid:ring-destructive/20 disabled:cursor-not-allowed disabled:opacity-50') }}>{{ $slot }}</select>
    <x-ui.icon name="chevron-down" class="pointer-events-none absolute end-3 top-1/2 size-4 -translate-y-1/2 opacity-50" />
</div>
