<div class="flex flex-col items-center gap-5 text-center md:flex-row md:justify-between md:text-start">
    <div class="max-w-2xl">
        @if ($block->eyebrow)<p @class(['mb-1.5 text-caption-1-semibold uppercase tracking-wider', 'text-white/80' => $light, 'text-accent-600' => ! $light])>{{ $block->eyebrow }}</p>@endif
        <h2 @class(['text-title-1-semibold text-balance', 'text-white' => $light, 'text-text-primary' => ! $light])>{{ $block->title }}</h2>
        @if ($block->subtitle)<p @class(['mt-2 text-headline-regular text-pretty', 'text-white/85' => $light, 'text-text-secondary' => ! $light])>{{ $block->subtitle }}</p>@endif
    </div>
    @if ($block->button_label && $block->button_url)
        <x-ui.button :href="$block->button_url" :variant="$light ? 'secondary' : 'primary'" iconRight="ri-arrow-right-line" class="shrink-0">{{ $block->button_label }}</x-ui.button>
    @endif
</div>
