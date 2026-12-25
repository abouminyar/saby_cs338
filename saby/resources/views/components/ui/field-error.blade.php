@props(['name'])
@error($name)
    <p id="{{ $name }}-error" {{ $attributes->class('text-destructive text-[0.8rem]') }}>{{ $message }}</p>
@enderror
