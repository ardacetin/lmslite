{{-- Accessibility tool: visitor-side display preferences (text size, contrast, spacing...). On/off in Settings. --}}
@php
    $a11yOptions = [
        'contrast' => ['icon' => 'ri-contrast-2-line', 'label' => __('High contrast'), 'hint' => __('Darker text and borders')],
        'links' => ['icon' => 'ri-underline', 'label' => __('Underline links'), 'hint' => __('Makes links easy to spot')],
        'spacing' => ['icon' => 'ri-text-spacing', 'label' => __('Text spacing'), 'hint' => __('More room between lines and letters')],
        'motion' => ['icon' => 'ri-pause-circle-line', 'label' => __('Stop animations'), 'hint' => __('No moving or sliding content')],
        'focus' => ['icon' => 'ri-focus-3-line', 'label' => __('Highlight focus'), 'hint' => __('A clear outline for keyboard users')],
        'cursor' => ['icon' => 'ri-cursor-line', 'label' => __('Large cursor'), 'hint' => __('A bigger mouse pointer')],
    ];
@endphp
<div x-data="{ open: false }" x-init="$watch('open', v => v && $nextTick(() => $refs.a11yClose.focus()))" @class(["fixed bottom-4 start-4 z-[55] print:hidden", $offset ?? null]) @keydown.escape.window="if (open) { open = false; $refs.a11yToggle.focus() }" @click.outside="open = false">
    <div x-show="open" x-cloak id="a11y-panel" role="dialog" aria-modal="false" aria-labelledby="a11y-title"
         x-transition:enter="transition duration-300 ease-smooth" x-transition:enter-start="translate-y-2 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
         x-transition:leave="transition duration-200 ease-smooth" x-transition:leave-end="translate-y-2 opacity-0"
         class="absolute bottom-14 start-0 max-h-[calc(100dvh-6rem)] w-[calc(100vw-2rem)] max-w-80 overflow-y-auto rounded-3xl border border-border-button-default bg-background-primary-default p-4 shadow-card">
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

        <ul class="mt-2 grid grid-cols-2 gap-2">
            @foreach ($a11yOptions as $flag => $opt)
                <li>
                    <button type="button" @click="$store.a11y.toggle('{{ $flag }}')" :aria-pressed="$store.a11y.flags.{{ $flag }}.toString()"
                            class="flex h-full w-full flex-col items-start gap-1 rounded-2xl p-3 text-start ring-1 ring-inset outline-none transition-colors duration-200 ease-smooth focus-visible:ring-2 focus-visible:ring-border-focus-ring"
                            :class="$store.a11y.flags.{{ $flag }} ? 'bg-accent-50 ring-accent-500 dark:bg-accent-950' : 'bg-background-primary-default ring-border-button-default hover:bg-background-secondary-hover'">
                        <i class="{{ $opt['icon'] }} text-[20px]" :class="$store.a11y.flags.{{ $flag }} ? 'text-accent-600 dark:text-accent-400' : 'text-foreground-icon-secondary'"></i>
                        <span class="text-body-2-medium text-text-primary">{{ $opt['label'] }}</span>
                        <span class="text-caption-1-regular text-text-tertiary">{{ $opt['hint'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <button type="button" @click="$store.a11y.reset()" x-show="$store.a11y.active > 0"
                class="mt-3 flex w-full items-center justify-center gap-1.5 rounded-xl py-2 text-body-medium text-text-secondary outline-none hover:bg-background-secondary-hover hover:text-text-primary focus-visible:ring-2 focus-visible:ring-border-focus-ring">
            <i class="ri-reset-left-line text-[16px]"></i>{{ __('Reset all') }}
        </button>
    </div>

    <button type="button" x-ref="a11yToggle" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="a11y-panel" aria-label="{{ __('Accessibility options') }}" title="{{ __('Accessibility options') }}"
            class="relative flex size-12 items-center justify-center rounded-full bg-button-primary text-text-white shadow-card outline-none transition-transform duration-300 ease-smooth hover:scale-105 active:scale-95 focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:ring-offset-2">
        <i class="ri-accessibility-line text-[24px] leading-none" aria-hidden="true"></i>
        <span x-show="$store.a11y.active > 0" x-cloak x-text="$store.a11y.active" class="absolute -top-1 -end-1 flex size-5 items-center justify-center rounded-full bg-background-primary-default text-caption-1-semibold text-accent-600 ring-2 ring-accent-500"></span>
    </button>
</div>
