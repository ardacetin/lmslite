@props(['name' => null, 'value' => null, 'label' => null, 'hint' => null, 'required' => false, 'rows' => 4, 'markdown' => false])
@php
    $errorKey = $name ? str_replace(['[', ']'], ['.', ''], $name) : null;
    $invalid = $errorKey && $errors->has($errorKey);
    $id = $attributes->get('id', $name);
    $val = $errorKey ? old($errorKey, $value) : $value;
@endphp
@if ($label)
<x-ui.field :label="$label" :name="$name" :for="$id" :hint="$hint" :required="$required">
@endif
@if ($markdown)
    <div class="w-full">
        <textarea x-data="markdownEditor" @if($name) name="{{ $name }}" @endif @if($id) id="{{ $id }}" @endif rows="{{ $rows }}" {{ $attributes->except('id') }}>{{ $val }}</textarea>
    </div>
@else
    <div @class(['flex w-full rounded-2lg p-2 ring-2 ring-inset ring-transparent transition-[background-color,box-shadow] duration-150',
        'bg-background-tertiary-error' => $invalid,
        'bg-background-tertiary-default hover:ring-border-button-hover focus-within:ring-border-button-active' => ! $invalid])>
        <textarea @if($name) name="{{ $name }}" @endif @if($id) id="{{ $id }}" @endif rows="{{ $rows }}" @if($required) required @endif
            {{ $attributes->except('id')->class('block w-full min-w-0 resize-y bg-transparent border-0 outline-none m-0 p-0 px-1 font-sans text-body-regular text-text-primary placeholder:text-text-tertiary') }}>{{ $val }}</textarea>
    </div>
@endif
@if ($label)
</x-ui.field>
@endif
