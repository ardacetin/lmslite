<x-layouts.app :title="$title" width="max-w-3xl">
    @push('head')
        <meta name="description" content="{{ $title }} · {{ $lmsSettings['site_name'] }}">
        <link rel="canonical" href="{{ route('legal.show', $page) }}">
    @endpush

    <article class="flex flex-col gap-6 pt-4">
        <header class="flex flex-col gap-2 border-b border-separator-border pb-6">
            <h1 class="text-display-4-semibold text-text-primary">{{ $title }}</h1>
            @if ($updatedAt)
                <p class="text-body-2-medium text-text-tertiary">{{ __('Last updated: :date', ['date' => $updatedAt->translatedFormat('d F Y')]) }}</p>
            @endif
        </header>
        <div class="prose-lms">{{ $html }}</div>
        @if ($others)
            <footer class="flex flex-wrap gap-2 border-t border-separator-border pt-6">
                @foreach ($others as $link)
                    <x-ui.button :href="$link['url']" variant="secondary" size="small" icon-right="ri-arrow-right-line">{{ $link['title'] }}</x-ui.button>
                @endforeach
            </footer>
        @endif
    </article>
</x-layouts.app>
