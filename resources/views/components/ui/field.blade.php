{{-- Label + control + hint/error wrapper --}}
@props(['label' => null, 'for' => null, 'name' => null, 'hint' => null, 'required' => false])
@php $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null; @endphp
<div {{ $attributes->class('flex flex-col gap-1.5') }}>
    @if ($label)
        <x-ui.label :for="$for ?? $name" :required="$required">{{ $label }}</x-ui.label>
    @endif
    {{ $slot }}
    @if ($errorKey && $errors->has($errorKey))
        <x-ui.hint error>{{ $errors->first($errorKey) }}</x-ui.hint>
    @elseif ($hint)
        <x-ui.hint>{{ $hint }}</x-ui.hint>
    @endif
</div>
