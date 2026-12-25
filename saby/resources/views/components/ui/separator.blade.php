@props(['orientation' => 'horizontal'])
<div role="separator" data-slot="separator" data-orientation="{{ $orientation }}" {{ $attributes->class('bg-border shrink-0 '.($orientation === 'vertical' ? 'h-full w-px' : 'h-px w-full')) }}></div>
