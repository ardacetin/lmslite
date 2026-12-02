{{-- Live proof strip under the hero: real counts from the site, never typed in by hand. --}}
<ul class="mt-4 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 rounded-2xl border border-border-button-default bg-background-primary-default px-5 py-3 text-body-2-regular text-text-secondary shadow-xs sm:justify-between" aria-label="{{ __('Platform in numbers') }}">
    @foreach ($proof as $item)
        <li class="flex items-center gap-2">
            <i class="{{ $item['icon'] }} text-[18px] text-accent-600"></i>
            <span><span class="text-body-semibold tabular-nums text-text-primary">{{ $item['value'] }}</span> {{ $item['label'] }}</span>
        </li>
    @endforeach
</ul>
