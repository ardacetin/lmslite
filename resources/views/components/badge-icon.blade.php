@props(['badge', 'size' => 'size-8'])
@php
    $colors = [
        'orange' => 'bg-status-orange-background text-status-orange-text', 'lime' => 'bg-status-lime-background text-status-lime-text',
        'green' => 'bg-status-lime-background text-status-lime-text', 'rose' => 'bg-status-rose-background text-status-rose-text',
        'red' => 'bg-status-rose-background text-status-rose-text', 'yellow' => 'bg-status-yellow-background text-status-yellow-text',
        'cyan' => 'bg-status-cyan-background text-status-cyan-text', 'blue' => 'bg-status-blue-background text-status-blue-text',
        'purple' => 'bg-status-purple-background text-status-purple-text', 'neutral' => 'bg-background-tertiary-default text-text-secondary',
    ];
@endphp
@if ($badge->image_url)
    <img src="{{ $badge->image_url }}" alt="" {{ $attributes->class("$size shrink-0 rounded-full object-cover") }}>
@else
    <span {{ $attributes->class("$size flex shrink-0 items-center justify-center rounded-full ".($colors[$badge->color] ?? $colors['yellow'])) }}><i class="{{ $badge->icon }}"></i></span>
@endif
