<x-layouts.app>
    @if ($slides->isNotEmpty())
        @include('home.slider', ['slides' => $slides])
    @endif

    @foreach ($blocks as ['block' => $block, 'data' => $data])
        @php $light = $block->background === 'accent'; @endphp
        <section @class(['mt-12',
            'rounded-3xl bg-background-secondary-default px-5 py-10 sm:px-10' => $block->background === 'muted',
            'relative overflow-hidden rounded-3xl bg-linear-to-br from-accent-500 to-accent-700 px-6 py-10 shadow-card sm:px-12' => $light])>
            @if ($light)
                <div class="pointer-events-none absolute -end-16 -top-16 size-72 rounded-full bg-white/15 blur-3xl"></div>
            @endif
            <div class="relative">
                @includeIf('home.blocks.'.$block->type->value, ['block' => $block, 'data' => $data, 'light' => $light])
            </div>
        </section>
    @endforeach

    @if ($slides->isEmpty() && $blocks->isEmpty())
        <x-ui.card class="mt-4"><x-ui.empty icon="ri-home-4-line" :title="$lmsSettings['site_name']" :description="__($lmsSettings['site_tagline'])"><x-ui.button :href="route('courses.index')">{{ __('Explore courses') }}</x-ui.button></x-ui.empty></x-ui.card>
    @endif
</x-layouts.app>
