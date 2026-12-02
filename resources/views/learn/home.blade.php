<x-layouts.app>
    @push('head')
        <meta name="description" content="{{ \Illuminate\Support\Str::limit(__($lmsSettings['site_tagline']), 160) }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="{{ $lmsSettings['site_name'] }}">
        <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(__($lmsSettings['site_tagline']), 200) }}">
        <meta property="og:url" content="{{ route('home') }}">
        @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
        <link rel="canonical" href="{{ route('home') }}">
    @endpush

    @if ($slides->isNotEmpty())
        @include('home.slider', ['slides' => $slides])
    @endif

    @if ($proof)
        @include('home.proof', ['proof' => $proof])
    @endif

    @foreach ($blocks as ['block' => $block, 'data' => $data])
        @php $light = $block->background === 'accent'; @endphp
        <section x-reveal @class(['mt-16',
            'rounded-3xl bg-background-secondary-default px-5 py-12 sm:px-10' => $block->background === 'muted',
            'relative overflow-hidden rounded-3xl bg-accent-600 px-6 py-12 shadow-card sm:px-12' => $light])>
            <div class="relative">
                @includeIf('home.blocks.'.$block->type->value, ['block' => $block, 'data' => $data, 'light' => $light])
            </div>
        </section>
    @endforeach

    @if ($slides->isEmpty() && $blocks->isEmpty())
        <x-ui.card class="mt-4"><x-ui.empty icon="ri-home-4-line" :title="$lmsSettings['site_name']" :description="__($lmsSettings['site_tagline'])"><x-ui.button :href="route('courses.index')">{{ __('Explore courses') }}</x-ui.button></x-ui.empty></x-ui.card>
    @endif
</x-layouts.app>
