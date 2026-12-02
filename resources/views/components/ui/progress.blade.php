@props(['value' => 0, 'label' => null, 'showValue' => false, 'size' => 'md'])
@php $v = max(0, min(100, (float) $value)); @endphp
<div {{ $attributes->class('flex w-full flex-col gap-1.5') }}>
    @if ($label || $showValue)
        <div class="flex items-center justify-between gap-2">
            @if ($label)<span class="text-body-medium text-text-primary">{{ $label }}</span>@endif
            @if ($showValue)<span class="shrink-0 text-body-medium text-text-secondary tabular-nums">%{{ round($v) }}</span>@endif
        </div>
    @endif
    <div class="relative w-full overflow-hidden rounded-full bg-border-button-default {{ $size === 'sm' ? 'h-1' : 'h-1.5' }}" role="progressbar" aria-valuenow="{{ $v }}" aria-valuemin="0" aria-valuemax="100">
        <span class="absolute inset-y-0 start-0 rounded-full bg-accent-500 transition-[width] duration-500" style="width: {{ $v }}%"></span>
    </div>
</div>
