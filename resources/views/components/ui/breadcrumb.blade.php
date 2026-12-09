{{-- items: [label => url|null] --}}
@props(['items' => []])
<nav aria-label="Breadcrumb" {{ $attributes->class('flex items-center gap-1 text-body-medium') }}>
    @foreach ($items as $label => $url)
        @if (! $loop->first)<i class="ri-arrow-right-s-line text-[16px] text-foreground-icon-quaternary rtl:-scale-x-100" aria-hidden="true"></i>@endif
        @if ($url && ! $loop->last)
            <a href="{{ $url }}" class="rounded-md px-1 text-text-secondary hover:text-text-primary">{{ $label }}</a>
        @else
            <span class="truncate px-1 text-text-primary" @if($loop->last) aria-current="page" @endif>{{ $label }}</span>
        @endif
    @endforeach
</nav>
@unless (request()->is('studio', 'studio/*'))
    @php
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')]];
        $last = array_key_last($items);
        foreach ($items as $label => $url) {
            // Only the current page may stand in for a missing link; other unlinked crumbs (a chapter) get no URL.
            $crumbs[] = array_filter(['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => (string) $label,
                'item' => $url ?: ($label === $last ? url()->current() : null)]);
        }
    @endphp
    <script type="application/ld+json">{!! \App\Support\Seo::jsonLd(['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs]) !!}</script>
@endunless
