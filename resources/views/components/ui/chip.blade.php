@props(['color' => 'neutral', 'size' => 'caption', 'icon' => null])
@php
    $colors = [
        'orange' => 'bg-status-orange-background text-status-orange-text',
        'lime' => 'bg-status-lime-background text-status-lime-text',
        'green' => 'bg-status-lime-background text-status-lime-text',
        'rose' => 'bg-status-rose-background text-status-rose-text',
        'red' => 'bg-status-rose-background text-status-rose-text',
        'yellow' => 'bg-status-yellow-background text-status-yellow-text',
        'cyan' => 'bg-status-cyan-background text-status-cyan-text',
        'blue' => 'bg-status-blue-background text-status-blue-text',
        'purple' => 'bg-status-purple-background text-status-purple-text',
        'neutral' => 'bg-background-tertiary-default text-text-secondary',
        'gray' => 'bg-background-secondary-default text-text-primary',
    ];
    $sizes = ['bold' => 'py-0.5 text-body-medium', 'subtle' => 'py-1 text-body-medium', 'caption' => 'py-0.5 text-caption-1-medium'];
@endphp
<span {{ $attributes->class('inline-flex items-center justify-center gap-1 rounded-md px-1.5 whitespace-nowrap '.($colors[$color] ?? $colors['neutral']).' '.($sizes[$size] ?? $sizes['caption'])) }}>
    @if ($icon)<i class="{{ $icon }} text-[13px] leading-none" aria-hidden="true"></i>@endif{{ $slot }}
</span>
