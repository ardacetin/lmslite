@props(['title' => null, 'description' => null, 'padding' => true])
<section {{ $attributes->class('flex flex-col rounded-2xl border border-border-button-default bg-background-primary-default shadow-xs') }}>
    @if ($title || isset($actions))
        <header class="flex items-start justify-between gap-3 border-b border-separator-border px-4 py-3">
            <div class="min-w-0">
                @if ($title)<h2 class="text-headline-semibold text-text-primary">{{ $title }}</h2>@endif
                @if ($description)<p class="text-body-2-regular text-text-secondary">{{ $description }}</p>@endif
            </div>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </header>
    @endif
    <div @class(['p-4' => $padding, 'flex-1'])>{{ $slot }}</div>
    @isset($footer)
        <footer class="flex items-center justify-end gap-2 border-t border-separator-border px-4 py-3">{{ $footer }}</footer>
    @endisset
</section>
