@props(['name' => '?'])
<span data-slot="avatar" {{ $attributes->class('relative flex size-8 shrink-0 overflow-hidden rounded-lg') }}>
    <span class="bg-muted flex size-full items-center justify-center rounded-[inherit] text-sm font-medium">{{ mb_substr(trim($name), 0, 1) }}</span>
</span>
