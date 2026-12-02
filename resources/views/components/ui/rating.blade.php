@props(['value' => 0, 'max' => 5])
<span {{ $attributes->class('inline-flex items-center gap-0.5 text-yellow-500') }} title="{{ number_format((float) $value, 1) }}">
    @for ($i = 1; $i <= $max; $i++)
        <i class="{{ $value >= $i ? 'ri-star-fill' : ($value >= $i - 0.5 ? 'ri-star-half-fill' : 'ri-star-line text-foreground-icon-quaternary') }} text-[14px] leading-none"></i>
    @endfor
</span>
