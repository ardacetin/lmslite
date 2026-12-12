@props(['name' => null, 'value' => null, 'label' => null, 'hint' => null, 'required' => false, 'rows' => 4, 'markdown' => false, 'rich' => false])
@php
    $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null;
    $invalid = $errorKey && $errors->has($errorKey);
    $id = $attributes->get('id', $name);
    $val = $errorKey ? old($errorKey, $value) : $value;
@endphp
@if ($label)
<div class="flex flex-col gap-1.5">
    <x-ui.label :for="$id" :required="$required">{{ $label }}</x-ui.label>
@endif
@if ($markdown || $rich)
    <x-ui.rich-editor :name="$name" :id="$id" :value="$val" :rows="$rows" :format="$rich ? 'html' : 'markdown'" :invalid="$invalid" :label="$label"
        :placeholder="$attributes->get('placeholder')" :min-height="$attributes->get('data-min-height')" />
@else
    <div @class(['flex w-full rounded-2lg p-2 ring-2 ring-inset ring-transparent transition-[background-color,box-shadow] duration-150',
        'bg-background-tertiary-error' => $invalid,
        'bg-background-tertiary-default hover:ring-border-button-hover focus-within:ring-border-button-active' => ! $invalid])>
        <textarea @if($name) name="{{ $name }}" @endif @if($id) id="{{ $id }}" @endif rows="{{ $rows }}" @if($required) required @endif
            {{ $attributes->except('id')->class('block w-full min-w-0 resize-y bg-transparent border-0 outline-none m-0 p-0 px-1 font-sans text-body-regular text-text-primary placeholder:text-text-tertiary') }}>{{ $val }}</textarea>
    </div>
@endif
@if ($invalid)
    <x-ui.hint error>{{ $errors->first($errorKey) }}</x-ui.hint>
@elseif ($hint)
    <x-ui.hint>{{ $hint }}</x-ui.hint>
@endif
@if ($label)
</div>
@endif
