@props(['name' => null, 'options' => [], 'value' => null, 'label' => null, 'hint' => null, 'required' => false, 'placeholder' => null, 'size' => 'medium'])
@php
    $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null;
    $invalid = $errorKey && $errors->has($errorKey);
    $id = $attributes->get('id', $name);
    $selected = $errorKey ? old($errorKey, $value) : $value;
    $selected = $selected instanceof \BackedEnum ? $selected->value : $selected;
@endphp
@if ($label)
<div class="flex flex-col gap-1.5">
    <x-ui.label :for="$id" :required="$required">{{ $label }}</x-ui.label>
@endif
<div @class(['relative flex w-full items-center rounded-2lg ring-2 ring-inset ring-transparent transition-[background-color,box-shadow] duration-150',
    $size === 'small' ? 'h-8' : 'h-9',
    'bg-background-tertiary-error' => $invalid,
    'bg-background-tertiary-default hover:ring-border-button-hover focus-within:ring-border-button-active' => ! $invalid])>
    <select @if($name) name="{{ $name }}" @endif @if($id) id="{{ $id }}" @endif @if($required) required @endif
        @if(! $label && ! $attributes->has('aria-label') && $placeholder) aria-label="{{ $placeholder }}" @endif
        {{ $attributes->except('id')->class('h-full w-full appearance-none bg-transparent border-0 outline-none ps-3 pe-8 font-sans text-body-regular text-text-primary cursor-pointer') }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) $selected === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    <i class="ri-arrow-down-s-line pointer-events-none absolute end-2 text-[18px] text-foreground-icon-tertiary" aria-hidden="true"></i>
</div>
@if ($invalid)
    <x-ui.hint error>{{ $errors->first($errorKey) }}</x-ui.hint>
@elseif ($hint)
    <x-ui.hint>{{ $hint }}</x-ui.hint>
@endif
@if ($label)
</div>
@endif
