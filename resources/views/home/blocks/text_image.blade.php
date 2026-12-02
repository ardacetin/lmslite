<div class="grid items-center gap-8 md:grid-cols-2">
    <div @class(['flex flex-col gap-4', 'md:order-2' => $block->image_position === 'left'])>
        @if ($block->eyebrow)<p @class(['text-caption-1-semibold uppercase tracking-wider', 'text-white/80' => $light, 'text-accent-600' => ! $light])>{{ $block->eyebrow }}</p>@endif
        @if ($block->title)<h2 @class(['text-title-1-semibold', 'text-white' => $light, 'text-text-primary' => ! $light])>{{ $block->title }}</h2>@endif
        @if ($block->subtitle)<p @class(['text-headline-regular', 'text-white/85' => $light, 'text-text-secondary' => ! $light])>{{ $block->subtitle }}</p>@endif
        @if ($block->body)<div @class(['prose-lms text-[16px]', '[&_*]:!text-white' => $light])>{!! $block->body_html !!}</div>@endif
        @if ($block->button_label && $block->button_url)
            <div><x-ui.button :href="$block->button_url" :variant="$light ? 'secondary' : 'primary'" iconRight="ri-arrow-right-line">{{ $block->button_label }}</x-ui.button></div>
        @endif
    </div>
    <div @class(['md:order-1' => $block->image_position === 'left'])>
        @if ($block->image_url)
            <img src="{{ $block->image_url }}" alt="" class="aspect-[4/3] w-full rounded-3xl object-cover shadow-card">
        @else
            {{-- Illustration placeholder: a stack of "lesson" cards --}}
            <div class="relative aspect-[4/3] w-full overflow-hidden rounded-3xl bg-linear-to-br from-accent-100 to-accent-200 p-8 dark:from-accent-950/60 dark:to-accent-900/40">
                <div class="absolute -end-10 -top-10 size-48 rounded-full bg-accent-300/40 blur-2xl"></div>
                <div class="relative flex h-full flex-col justify-center gap-3">
                    @foreach ([['ri-checkbox-circle-fill', 'text-state-success-base', 'w-full'], ['ri-play-circle-fill', 'text-accent-600', 'w-11/12'], ['ri-lock-line', 'text-foreground-icon-quaternary', 'w-10/12']] as [$icon, $color, $w])
                        <div class="{{ $w }} flex items-center gap-3 rounded-2xl bg-background-primary-default p-4 shadow-dropdown">
                            <i class="{{ $icon }} {{ $color }} text-[22px]"></i>
                            <div class="flex flex-1 flex-col gap-1.5"><span class="h-2 w-2/3 rounded-full bg-background-tertiary-default"></span><span class="h-2 w-1/3 rounded-full bg-background-tertiary-default"></span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
