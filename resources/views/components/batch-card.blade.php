@props(['batch'])
<a href="{{ route('batches.show', $batch) }}" {{ $attributes->class('flex flex-col gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs transition-shadow hover:shadow-md') }}>
    <div class="flex items-start justify-between gap-2">
        <h3 class="line-clamp-2 text-headline-semibold text-text-primary">{{ $batch->title }}</h3>
        <x-ui.chip :color="$batch->medium->color()">{{ $batch->medium->label() }}</x-ui.chip>
    </div>
    @if ($batch->description)<p class="line-clamp-2 text-body-2-regular text-text-secondary">{{ $batch->description }}</p>@endif
    <div class="mt-auto flex flex-col gap-1.5 text-body-2-medium text-text-secondary">
        <span class="flex items-center gap-1.5"><i class="ri-calendar-line text-foreground-icon-tertiary"></i>{{ $batch->start_date->translatedFormat('d M Y') }} – {{ $batch->end_date->translatedFormat('d M Y') }}</span>
        @if ($batch->start_time)<span class="flex items-center gap-1.5"><i class="ri-time-line text-foreground-icon-tertiary"></i>{{ substr($batch->start_time, 0, 5) }}–{{ substr((string) $batch->end_time, 0, 5) }} ({{ $batch->timezone }})</span>@endif
        <span class="flex items-center gap-3">
            @isset($batch->courses_count)<span class="flex items-center gap-1"><i class="ri-book-open-line text-foreground-icon-tertiary"></i>{{ trans_choice(':count course|:count courses', $batch->courses_count) }}</span>@endisset
            @if ($batch->seat_count)<span class="flex items-center gap-1"><i class="ri-armchair-line text-foreground-icon-tertiary"></i>{{ __(':left seats left', ['left' => $batch->seatsLeft()]) }}</span>@endif
        </span>
    </div>
</a>
