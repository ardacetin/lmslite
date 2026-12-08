<a href="{{ route('home') }}" {{ $attributes ?? '' }} class="flex min-w-0 items-center gap-2">
    @if ($lmsSettings['logo'])
        <img src="{{ Storage::disk('public')->url($lmsSettings['logo']) }}" alt="{{ $lmsSettings['site_name'] }}" class="h-7 w-auto max-w-40 object-contain">
    @else
        <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-linear-to-b from-accent-500 to-accent-600 text-white shadow-nav-selected"><i class="ri-graduation-cap-fill text-[16px] leading-none"></i></span>
    @endif
    @if (! $lmsSettings['logo'] || $lmsSettings['logo_show_name'])
        <span class="truncate text-headline-semibold text-text-primary">{{ $lmsSettings['site_name'] }}</span>
    @else
        <span class="sr-only">{{ $lmsSettings['site_name'] }}</span>
    @endif
</a>
