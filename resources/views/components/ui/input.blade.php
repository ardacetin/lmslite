@props(['name' => null, 'type' => 'text', 'value' => null, 'icon' => null, 'size' => 'medium', 'label' => null, 'hint' => null, 'required' => false])
@php
    $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null;
    $invalid = $errorKey && $errors->has($errorKey);
    $id = $attributes->get('id', $name);
    $toggle = $type === 'password' && ! $attributes->has('no-toggle');
    $attributes = $attributes->except('no-toggle');
    $val = $type === 'password' ? null : ($errorKey ? old($errorKey, $value) : $value);
    $shell = 'relative flex w-full items-center gap-2 rounded-2lg ring-2 ring-inset ring-transparent transition-[background-color,box-shadow,color] duration-150 ease '
        .($size === 'small' ? 'h-8 px-1.5 py-2 ' : 'p-2 ')
        .($invalid ? 'bg-background-tertiary-error text-foreground-icon-error' : 'bg-background-tertiary-default text-foreground-icon-tertiary hover:ring-border-button-hover focus-within:ring-border-button-active');
@endphp
@if ($label)
<div class="flex flex-col gap-1.5">
    <x-ui.label :for="$id" :required="$required">{{ $label }}</x-ui.label>
@endif
<div class="{{ $shell }}" @if($toggle) x-data="{ show: false }" @endif>
    @if ($icon)<i class="{{ $icon }} text-[18px] leading-none shrink-0" aria-hidden="true"></i>@endif
    <input type="{{ $type }}" @if($name) name="{{ $name }}" @endif @if($id) id="{{ $id }}" @endif
        @if($toggle) :type="show ? 'text' : 'password'" @endif
        @if(! is_null($val)) value="{{ $val }}" @endif @if($required) required @endif @if($invalid) aria-invalid="true" @endif
        @if(! $label && ! $attributes->has('aria-label') && $attributes->has('placeholder')) aria-label="{{ $attributes->get('placeholder') }}" @endif
        {{ $attributes->except('id')->class('min-w-0 flex-1 bg-transparent border-0 outline-none p-0 px-1 m-0 font-sans text-body-regular text-text-primary placeholder:text-text-tertiary disabled:text-input-disabled-text') }}>
    {{ $trailing ?? '' }}
    @if ($toggle)
        <button type="button" class="flex shrink-0 rounded-md p-0.5 text-foreground-icon-tertiary hover:text-foreground-icon-primary focus-visible:outline-2 focus-visible:outline-accent-500"
                @click="show = ! show" :aria-pressed="show" aria-label="{{ __('Show password') }}">
            <i class="text-[18px] leading-none" :class="show ? 'ri-eye-off-line' : 'ri-eye-line'" aria-hidden="true"></i>
        </button>
    @endif
</div>
@if ($invalid)
    <x-ui.hint error>{{ $errors->first($errorKey) }}</x-ui.hint>
@elseif ($hint)
    <x-ui.hint>{{ $hint }}</x-ui.hint>
@endif
@if ($label)
</div>
@endif
