@props(['type' => 'info'])
@php
    $map = [
        'success' => ['bg-notification-success-background text-notification-success-foreground', 'ri-checkbox-circle-fill'],
        'error' => ['bg-notification-error-background text-notification-error-foreground', 'ri-error-warning-fill'],
        'info' => ['bg-notification-information-background text-notification-information-foreground', 'ri-information-fill'],
    ];
    [$cls, $icon] = $map[$type] ?? $map['info'];
@endphp
<div {{ $attributes->class('flex items-start gap-2 rounded-2lg px-3 py-2.5 text-body-medium '.$cls) }} role="status">
    <i class="{{ $icon }} mt-px text-[18px] leading-none"></i>
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
