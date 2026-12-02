@include('home.heading', ['center' => true, 'light' => $light])
@php $steps = $block->items ?? []; $n = count($steps); @endphp
<ol @class(['relative grid gap-4 sm:grid-cols-2', 'lg:grid-cols-3' => $n === 3 || $n >= 5, 'lg:grid-cols-4' => $n === 4])>
    @foreach ($steps as $i => $step)
        <li @class(['relative flex flex-col gap-3 rounded-2xl p-6',
            'bg-white/10 text-white' => $light,
            'border border-border-button-default bg-background-primary-default shadow-xs' => ! $light])>
            <span @class(['flex size-10 items-center justify-center rounded-full text-headline-semibold tabular-nums',
                'bg-white text-accent-700' => $light, 'bg-accent-600 text-white' => ! $light])>{{ $i + 1 }}</span>
            <h3 @class(['text-headline-semibold text-balance', 'text-text-primary' => ! $light])>{{ $step['title'] ?? '' }}</h3>
            @if (! empty($step['text']))<p @class(['text-body-2-regular text-pretty', 'text-white/80' => $light, 'text-text-secondary' => ! $light])>{{ $step['text'] }}</p>@endif
        </li>
    @endforeach
</ol>
@if ($block->button_label && $block->button_url)
    <div class="mt-8 flex justify-center"><x-ui.button :href="$block->button_url" :variant="$light ? 'secondary' : 'primary'" iconRight="ri-arrow-right-line">{{ $block->button_label }}</x-ui.button></div>
@endif
