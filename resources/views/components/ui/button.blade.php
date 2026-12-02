@props([
    'variant' => 'primary',
    'size' => 'medium',
    'href' => null,
    'icon' => null,
    'iconRight' => null,
    'iconOnly' => false,
    'type' => 'submit',
])
@php
    $base = 'inline-flex items-center justify-center gap-0.5 whitespace-nowrap overflow-hidden font-sans select-none cursor-pointer button-press-motion outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-border-focus-ring disabled:cursor-not-allowed aria-disabled:cursor-not-allowed';
    $sizes = [
        'medium' => 'h-9 rounded-2lg p-2 text-body-medium',
        'small' => 'h-8 rounded-lg px-2 py-1.5 text-body-medium',
        'xs' => 'h-6 rounded-sm px-2 text-caption-1-semibold',
    ];
    $iconOnlySizes = ['medium' => 'size-9 p-0', 'small' => 'size-8 p-0', 'xs' => 'size-6 p-0'];
    $iconSizes = ['medium' => 'text-[20px]', 'small' => 'text-[18px]', 'xs' => 'text-[14px]'];
    $labelPad = $size === 'medium' ? 'px-1' : 'px-0.5';
    $variants = [
        'primary' => 'bg-button-primary text-text-white shadow-xs disabled:text-button-primary-disabled-foreground disabled:shadow-none',
        'danger' => 'bg-button-danger text-text-white shadow-xs disabled:shadow-none',
        'secondary' => 'bg-background-primary-default text-text-primary border border-border-button-default shadow-xs hover:bg-background-primary-hover hover:border-border-button-hover active:bg-background-primary-active active:border-border-button-active disabled:bg-background-primary-disabled disabled:text-text-tertiary',
        'ghost' => 'bg-button-ghost-background text-button-ghost-foreground hover:bg-button-ghost-hover active:bg-button-ghost-active disabled:text-button-ghost-disabled-foreground',
        'plain' => 'text-text-secondary hover:bg-background-secondary-hover hover:text-text-primary',
    ];
    $classes = implode(' ', [$base, $sizes[$size] ?? $sizes['medium'], $iconOnly ? ($iconOnlySizes[$size] ?? '') : '', $variants[$variant] ?? $variants['primary']]);
    $iconClass = 'shrink-0 leading-none '.($iconSizes[$size] ?? $iconSizes['medium']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if ($icon)<i class="{{ $icon }} {{ $iconClass }}" aria-hidden="true"></i>@endif
        @unless ($iconOnly)<span class="{{ $labelPad }}">{{ $slot }}</span>@else<span class="sr-only">{{ $slot }}</span>@endunless
        @if ($iconRight)<i class="{{ $iconRight }} {{ $iconClass }}" aria-hidden="true"></i>@endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>
        @if ($icon)<i class="{{ $icon }} {{ $iconClass }}" aria-hidden="true"></i>@endif
        @unless ($iconOnly)<span class="{{ $labelPad }}">{{ $slot }}</span>@else<span class="sr-only">{{ $slot }}</span>@endunless
        @if ($iconRight)<i class="{{ $iconRight }} {{ $iconClass }}" aria-hidden="true"></i>@endif
    </button>
@endif
