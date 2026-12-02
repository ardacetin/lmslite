{{-- Section heading shared by blocks. Expects $block; optional $center, $light. --}}
@php $center = $center ?? false; $light = $light ?? false; @endphp
@if ($block->eyebrow || $block->title || $block->subtitle || $block->button_label)
    <div @class(['mb-6 flex flex-col gap-3', 'items-center text-center' => $center, 'sm:flex-row sm:items-end sm:justify-between' => ! $center])>
        <div @class(['max-w-2xl', 'mx-auto' => $center])>
            @if ($block->eyebrow)<p @class(['mb-1.5 text-caption-1-semibold uppercase tracking-wider', 'text-white/80' => $light, 'text-accent-600' => ! $light])>{{ $block->eyebrow }}</p>@endif
            @if ($block->title)<h2 @class(['text-title-2-semibold text-balance', 'text-white' => $light, 'text-text-primary' => ! $light])>{{ $block->title }}</h2>@endif
            @if ($block->subtitle)<p @class(['mt-2 text-body-regular text-pretty', 'text-white/85' => $light, 'text-text-secondary' => ! $light])>{{ $block->subtitle }}</p>@endif
        </div>
        @if (! $center && $block->button_label && $block->button_url)
            <a href="{{ $block->button_url }}" class="inline-flex shrink-0 items-center gap-1 text-body-medium text-accent-600 hover:underline">{{ $block->button_label }}<i class="ri-arrow-right-line rtl:-scale-x-100"></i></a>
        @endif
    </div>
@endif
