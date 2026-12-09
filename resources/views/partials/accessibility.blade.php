{{-- Accessibility tool: visitor-side display preferences (contrast, magnifier, readable font...). On/off in Settings. --}}
@php
    // Flag => [icon, label, pointer-only]. Magnifier and text magnifier follow the mouse, so they are hidden on touch screens.
    $a11yOptions = [
        'contrast' => ['ri-sun-line', __('Bright high contrast'), false],
        'dark' => ['ri-contrast-2-line', __('Contrast mode'), false],
        'mono' => ['ri-contrast-drop-2-line', __('Monochrome'), false],
        'magnifier' => ['ri-zoom-in-line', __('Magnifier'), true],
        'font' => ['ri-font-family', __('Readable font'), false],
        'alt' => ['ri-image-line', __('Image descriptions'), true],
        'links' => ['ri-links-line', __('Highlight links'), false],
        'headings' => ['ri-heading', __('Highlight headings'), false],
        'elements' => ['ri-mark-pen-line', __('Highlight elements'), false],
        'zoom' => ['ri-expand-diagonal-line', __('Zoom buttons'), false],
        'reader' => ['ri-article-line', __('Readable mode'), false],
        'textzoom' => ['ri-search-eye-line', __('Text magnifier'), true],
        'spacing' => ['ri-text-spacing', __('Text spacing'), false],
        'motion' => ['ri-pause-circle-line', __('Stop animations'), false],
        'cursor' => ['ri-cursor-line', __('Large cursor'), false],
    ];
    $a11yStrings = ['image' => __('Image description'), 'noAlt' => __('This image has no description.')];
@endphp
<div x-data="{ open: false }" x-init="$watch('open', v => v && $nextTick(() => $refs.a11yClose.focus()))" data-a11y-i18n="{{ json_encode($a11yStrings) }}"
     @class(["a11y-root fixed bottom-4 start-4 z-[55] print:hidden", $offset ?? null]) @keydown.escape.window="if (open) { open = false; $refs.a11yToggle.focus() }" @click.outside="open = false">
    <div x-show="open" x-cloak id="a11y-panel" role="dialog" aria-modal="false" aria-labelledby="a11y-title"
         x-transition:enter="transition duration-300 ease-smooth" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
         x-transition:leave="transition duration-200 ease-smooth" x-transition:leave-end="translate-y-2 opacity-0"
         class="absolute bottom-14 start-0 max-h-[calc(100dvh-6rem)] w-[calc(100vw-2rem)] max-w-96 overflow-y-auto rounded-3xl border border-border-button-default bg-background-primary-default p-4 shadow-card">
        <div class="flex items-center justify-between gap-2">
            <h2 id="a11y-title" class="flex items-center gap-2 text-body-semibold text-text-primary"><i class="ri-accessibility-line text-[18px]"></i>{{ __('Accessibility') }}</h2>
            <button type="button" x-ref="a11yClose" @click="open = false; $refs.a11yToggle.focus()" class="flex size-8 items-center justify-center rounded-lg text-foreground-icon-secondary hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring outline-none" aria-label="{{ __('Close') }}"><i class="ri-close-line text-[18px]"></i></button>
        </div>

        <div class="mt-3 rounded-2xl bg-background-secondary-default p-3">
            <div class="flex items-center justify-between gap-2">
                <span id="a11y-text-label" class="flex items-center gap-2 text-body-medium text-text-primary"><i class="ri-font-size text-[18px] text-foreground-icon-secondary"></i>{{ __('Text size') }}</span>
                <div class="flex items-center gap-1" role="group" aria-labelledby="a11y-text-label">
                    <button type="button" @click="$store.a11y.setText($store.a11y.text - 1)" :disabled="$store.a11y.text === 0" class="flex size-8 items-center justify-center rounded-lg bg-background-primary-default text-body-semibold text-text-primary shadow-xs outline-none hover:bg-background-primary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring disabled:opacity-40" aria-label="{{ __('Smaller text') }}">A−</button>
                    <span class="w-12 text-center text-caption-1-semibold text-text-secondary tabular-nums" aria-live="polite" x-text="(100 + $store.a11y.text * 12.5) + '%'">100%</span>
                    <button type="button" @click="$store.a11y.setText($store.a11y.text + 1)" :disabled="$store.a11y.text === 3" class="flex size-8 items-center justify-center rounded-lg bg-background-primary-default text-body-semibold text-text-primary shadow-xs outline-none hover:bg-background-primary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring disabled:opacity-40" aria-label="{{ __('Larger text') }}">A+</button>
                </div>
            </div>
        </div>

        <ul class="mt-2 grid grid-cols-3 gap-2">
            @foreach ($a11yOptions as $flag => [$icon, $label, $pointerOnly])
                <li @class(['pointer-coarse:hidden' => $pointerOnly])>
                    <button type="button" @click="$store.a11y.toggle('{{ $flag }}')" :aria-pressed="$store.a11y.flags.{{ $flag }}.toString()" data-a11y-flag="{{ $flag }}"
                            class="flex h-full min-h-24 w-full flex-col items-center justify-center gap-2 rounded-2xl px-2 py-3 text-center ring-1 ring-inset outline-none transition-colors duration-200 ease-smooth focus-visible:ring-2 focus-visible:ring-border-focus-ring active:scale-[0.98]"
                            :class="$store.a11y.flags.{{ $flag }} ? 'bg-accent-50 ring-accent-500 dark:bg-accent-950' : 'bg-background-primary-default ring-border-button-default hover:bg-background-secondary-hover'">
                        <i class="{{ $icon }} text-[24px] leading-none" aria-hidden="true" :class="$store.a11y.flags.{{ $flag }} ? 'text-accent-600 dark:text-accent-400' : 'text-foreground-icon-secondary'"></i>
                        <span class="text-caption-1-medium text-balance text-text-primary">{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <button type="button" @click="$store.a11y.reset()" x-show="$store.a11y.active > 0"
                class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-body-medium text-text-secondary outline-none hover:bg-background-secondary-hover hover:text-text-primary focus-visible:ring-2 focus-visible:ring-border-focus-ring">
            <i class="ri-reset-left-line text-[16px]"></i>{{ __('Reset all') }}
        </button>
    </div>

    <div class="flex items-center gap-2">
        <button type="button" x-ref="a11yToggle" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="a11y-panel" aria-label="{{ __('Accessibility options') }}" title="{{ __('Accessibility options') }}"
                class="relative flex size-12 shrink-0 items-center justify-center rounded-full bg-button-primary text-text-white shadow-card outline-none transition-transform duration-300 ease-smooth hover:scale-105 active:scale-95 focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:ring-offset-2">
            <i class="ri-accessibility-line text-[24px] leading-none" aria-hidden="true"></i>
            <span x-show="$store.a11y.active > 0" x-cloak x-text="$store.a11y.active" class="absolute -top-1 -end-1 flex size-5 items-center justify-center rounded-full bg-background-primary-default text-caption-1-semibold text-accent-600 ring-2 ring-accent-500"></span>
        </button>

        {{-- Zoom buttons: scale the whole page, like the browser zoom. --}}
        <div x-show="$store.a11y.flags.zoom" x-cloak role="group" aria-label="{{ __('Page zoom') }}"
             class="flex items-center gap-1 rounded-full border border-border-button-default bg-background-primary-default p-1 shadow-card">
            <button type="button" @click="$store.a11y.setZoom($store.a11y.zoom - 1)" :disabled="$store.a11y.zoom === 0" class="flex size-10 items-center justify-center rounded-full text-text-primary outline-none hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring disabled:opacity-40" aria-label="{{ __('Zoom out') }}"><i class="ri-zoom-out-line text-[20px]" aria-hidden="true"></i></button>
            <span class="w-12 text-center text-caption-1-semibold text-text-secondary tabular-nums" aria-live="polite" x-text="Math.round($store.a11y.zoomFactor * 100) + '%'">100%</span>
            <button type="button" @click="$store.a11y.setZoom($store.a11y.zoom + 1)" :disabled="$store.a11y.zoom === $store.a11y.maxZoom" class="flex size-10 items-center justify-center rounded-full text-text-primary outline-none hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring disabled:opacity-40" aria-label="{{ __('Zoom in') }}"><i class="ri-zoom-in-line text-[20px]" aria-hidden="true"></i></button>
        </div>
    </div>
</div>
