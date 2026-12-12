@props(['icon' => 'ri-inbox-line', 'title', 'description' => null, 'filterable' => false])
@php
    // On a list with a search or filters, an empty result means "nothing matched", not "nothing yet".
    $filtered = $filterable && collect(['q', 'status', 'type', 'role', 'course'])->contains(fn ($key) => request()->filled($key));
    if ($filtered) {
        $icon = 'ri-search-line';
        $title = __('No results found');
        $description = __('Try a different search or filter.');
    }
@endphp
<div {{ $attributes->class('flex flex-col items-center justify-center gap-2 px-6 py-12 text-center') }}>
    <span class="mb-1 flex size-10 items-center justify-center rounded-full bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $icon }} text-[20px] leading-none" aria-hidden="true"></i></span>
    <p class="text-body-medium text-text-primary">{{ $title }}</p>
    @if ($description)<p class="max-w-sm text-body-regular text-text-secondary">{{ $description }}</p>@endif
    @if ($filtered)
        <div class="mt-3 flex gap-2"><x-ui.button :href="url()->current()" variant="secondary" icon="ri-close-line">{{ __('Clear filters') }}</x-ui.button></div>
    @elseif ($slot->isNotEmpty())
        <div class="mt-3 flex gap-2">{{ $slot }}</div>
    @endif
</div>
