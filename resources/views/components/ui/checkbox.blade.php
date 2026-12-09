@props(['name' => null, 'value' => '1', 'checked' => false, 'label' => null, 'description' => null])
@php
    $isMulti = $name && str_ends_with($name, '[]');
    $errorKey = $name ? rtrim(str_replace(['[', ']'], ['.', ''], $name), '.') : null;
    $isChecked = $errorKey && old()
        ? ($isMulti ? in_array((string) $value, array_map('strval', (array) old($errorKey, [])), true) : (bool) old($errorKey))
        : $checked;
    $id = $attributes->get('id', $name ? $name.'_'.$value : null);
@endphp
<label class="group inline-flex cursor-pointer items-start gap-2 select-none" @if($id) for="{{ $id }}" @endif>
    <span class="relative mt-0.5 flex size-4 shrink-0">
        <input type="checkbox" @if($name) name="{{ $name }}" @endif value="{{ $value }}" @if($id) id="{{ $id }}" @endif @checked($isChecked)
            {{ $attributes->except('id')->class('peer size-4 cursor-pointer appearance-none rounded-sm border border-border-checkbox-default bg-background-primary-default shadow-xs transition-[background-color,border-color] duration-150 hover:border-border-checkbox-hover checked:border-transparent checked:bg-linear-to-b checked:from-accent-500 checked:to-accent-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:ring-offset-2 disabled:opacity-50') }}>
        <i class="ri-check-line pointer-events-none absolute inset-0 hidden items-center justify-center text-[13px] leading-none text-white peer-checked:flex" aria-hidden="true"></i>
    </span>
    @if ($label || $slot->isNotEmpty())
        <span class="flex flex-col">
            <span class="text-body-medium text-text-primary">{{ $label ?? $slot }}</span>
            @if ($description)<span class="text-caption-1-regular text-text-secondary">{{ $description }}</span>@endif
        </span>
    @endif
</label>
