{{-- Large tagline. Words light up one by one as they scroll past the middle of the screen. --}}
@php $lines = preg_split('/\R/', trim((string) $block->title)); $w = 0; @endphp
<div class="mx-auto max-w-[680px] py-6 text-center sm:py-12" x-data="wordReveal">
    @if ($block->eyebrow)<p @class(['mb-4 text-caption-1-semibold uppercase tracking-wider', 'text-white/80' => $light, 'text-accent-600' => ! $light])>{{ $block->eyebrow }}</p>@endif
    <p @class(['text-4xl font-semibold tracking-tight text-balance sm:text-5xl', 'text-white' => $light, 'text-text-primary' => ! $light])>
        @foreach ($lines as $line)
            <span class="block">@foreach (preg_split('/\s+/', trim($line), -1, PREG_SPLIT_NO_EMPTY) as $word)<span data-word class="inline-block opacity-100 transition-opacity duration-500 ease-smooth">{{ $word }}</span>{{ $loop->last ? '' : ' ' }}@endforeach</span>
        @endforeach
    </p>
    @if ($block->subtitle)<p @class(['mx-auto mt-6 max-w-xl text-headline-regular text-pretty', 'text-white/85' => $light, 'text-text-secondary' => ! $light])>{{ $block->subtitle }}</p>@endif
</div>
