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
