@props(['name', 'value', 'checked' => false, 'label' => null])
<label class="inline-flex cursor-pointer items-center gap-2 select-none">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked)
        {{ $attributes->class('size-4 cursor-pointer appearance-none rounded-full border border-border-checkbox-default bg-background-primary-default shadow-xs transition-all duration-150 checked:border-[5px] checked:border-accent-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:ring-offset-2') }}>
    <span class="text-body-medium text-text-primary">{{ $label ?? $slot }}</span>
</label>
