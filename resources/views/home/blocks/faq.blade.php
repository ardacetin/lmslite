@php $faqs = array_values(array_filter($block->items ?? [], fn ($q) => filled($q['title'] ?? null))); @endphp
@if ($faqs)
    <div class="mx-auto max-w-3xl">
        @include('home.heading', ['center' => true, 'light' => $light])
        <div x-data="{ open: 0 }" class="flex flex-col gap-2">
            @foreach ($faqs as $i => $faq)
                <div @class(['rounded-2xl transition-colors duration-300 ease-smooth',
                    'bg-white/10 text-white' => $light,
                    'border border-border-button-default bg-background-primary-default' => ! $light])>
                    <h3>
                        <button type="button" id="faq-{{ $block->id ?? 'd' }}-{{ $i }}-q" @click="open = open === {{ $i }} ? null : {{ $i }}"
                                :aria-expanded="open === {{ $i }} ? 'true' : 'false'" aria-controls="faq-{{ $block->id ?? 'd' }}-{{ $i }}-a"
                                class="flex w-full items-center justify-between gap-4 rounded-2xl px-5 py-4 text-start text-body-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent-500">
                            <span class="text-pretty">{{ $faq['title'] }}</span>
                            <i class="ri-add-line shrink-0 text-[20px] transition-transform duration-500 ease-smooth" :class="open === {{ $i }} && 'rotate-45'"></i>
                        </button>
                    </h3>
                    <div id="faq-{{ $block->id ?? 'd' }}-{{ $i }}-a" role="region" aria-labelledby="faq-{{ $block->id ?? 'd' }}-{{ $i }}-q" x-show="open === {{ $i }}" x-collapse @if ($i > 0) x-cloak @endif>
                        <p @class(['px-5 pb-5 text-body-regular text-pretty whitespace-pre-line', 'text-white/85' => $light, 'text-text-secondary' => ! $light])>{{ $faq['text'] ?? '' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @push('head')
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q['title'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q['text'] ?? '']], $faqs),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endpush
@endif
