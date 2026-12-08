@php
    $logoLight = $lmsSettings['logo'];
    $logoDark = $lmsSettings['logo_dark'] ?? null;
    $imgClass = 'h-7 w-auto max-w-40 object-contain';
@endphp
<a href="{{ route('home') }}" {{ $attributes ?? '' }} class="flex min-w-0 items-center gap-2">
    {{-- Light theme: the logo, or the default mark. --}}
    @if ($logoLight)
        <img src="{{ Storage::disk('public')->url($logoLight) }}" alt="{{ $lmsSettings['site_name'] }}" @class([$imgClass, 'dark:hidden' => $logoDark])>
    @else
        <span @class(['flex size-7 shrink-0 items-center justify-center rounded-lg bg-linear-to-b from-accent-500 to-accent-600 text-white shadow-nav-selected', 'dark:hidden' => $logoDark])><i class="ri-graduation-cap-fill text-[16px] leading-none"></i></span>
    @endif
    {{-- Dark theme: its own logo when one is uploaded. --}}
    @if ($logoDark)
        <img src="{{ Storage::disk('public')->url($logoDark) }}" alt="{{ $lmsSettings['site_name'] }}" class="{{ $imgClass }} hidden dark:block">
    @endif
    @if (! ($logoLight || $logoDark) || $lmsSettings['logo_show_name'])
        <span class="truncate text-headline-semibold text-text-primary">{{ $lmsSettings['site_name'] }}</span>
    @else
        <span class="sr-only">{{ $lmsSettings['site_name'] }}</span>
    @endif
</a>
