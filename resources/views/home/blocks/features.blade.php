@include('home.heading', ['center' => true, 'light' => $light])
@php $n = count($block->items ?? []); @endphp
<div @class(['grid gap-4 sm:grid-cols-2', 'lg:grid-cols-3' => $n === 3 || $n >= 5, 'lg:grid-cols-4' => $n === 4])>
    @foreach ($block->items ?? [] as $i => $item)
        <div @class(['group relative overflow-hidden rounded-2xl border p-5 transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md',
            'border-white/20 bg-white/10 text-white' => $light,
            'border-border-button-default bg-background-primary-default shadow-xs' => ! $light])>
            <span @class(['mb-4 flex size-11 items-center justify-center rounded-2lg text-white shadow-nav-selected bg-linear-to-b',
                ['from-accent-500 to-accent-600', 'from-violet-500 to-violet-600', 'from-emerald-500 to-emerald-600', 'from-orange-400 to-orange-500', 'from-rose-500 to-rose-600', 'from-cyan-500 to-cyan-600'][$i % 6]])>
                <i class="{{ $item['icon'] ?? 'ri-star-line' }} text-[22px] leading-none"></i>
            </span>
            <h3 @class(['text-headline-semibold', 'text-text-primary' => ! $light])>{{ $item['title'] ?? '' }}</h3>
            @if (! empty($item['text']))<p @class(['mt-1.5 text-body-2-regular', 'text-white/80' => $light, 'text-text-secondary' => ! $light])>{{ $item['text'] }}</p>@endif
        </div>
    @endforeach
</div>
