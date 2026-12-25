@props(['label', 'name', 'required' => false, 'hint' => null, 'showError' => true])
<div {{ $attributes->class('grid gap-2') }} data-slot="field">
    <x-ui.label :for="$name" :required="$required">{{ $label }}</x-ui.label>
    {{ $slot }}
    @if ($hint && ! $errors->has($name))
        <p class="text-muted-foreground text-[0.8rem]">{{ $hint }}</p>
    @endif
    @if ($showError)
        <x-ui.field-error :name="$name" />
    @endif
</div>
