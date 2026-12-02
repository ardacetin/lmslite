@props(['label', 'value', 'icon' => 'ri-bar-chart-line', 'hint' => null])
<div {{ $attributes->class('flex flex-col gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs') }}>
    <div class="flex items-center justify-between">
        <span class="text-body-medium text-text-secondary">{{ $label }}</span>
        <span class="flex size-8 items-center justify-center rounded-lg bg-stat-card-icon-background text-foreground-icon-secondary"><i class="{{ $icon }} text-[18px] leading-none"></i></span>
    </div>
    <div class="text-title-1-semibold text-text-primary tabular-nums">{{ $value }}</div>
    @if ($hint)<div class="text-caption-1-medium text-text-tertiary">{{ $hint }}</div>@endif
</div>
