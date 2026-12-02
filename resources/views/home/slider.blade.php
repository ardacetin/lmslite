{{-- Hero slider. Themes are decorative gradients; an uploaded image replaces them with a darkened photo. --}}
@php
    $themes = [
        'accent' => 'from-accent-500 via-accent-600 to-indigo-800',
        'ocean' => 'from-sky-500 via-cyan-600 to-blue-800',
        'emerald' => 'from-emerald-500 via-teal-600 to-cyan-800',
        'sunset' => 'from-orange-400 via-rose-500 to-fuchsia-700',
        'violet' => 'from-violet-500 via-purple-600 to-indigo-800',
        'midnight' => 'from-slate-700 via-slate-800 to-neutral-950',
    ];
@endphp
<section x-data="slider({ count: {{ $slides->count() }}, interval: 6500 })" x-on:keydown.left="prev()" x-on:keydown.right="next()"
         @mouseenter="pause()" @mouseleave="resume()" @focusin="pause()" @focusout="resume()"
         class="relative mt-2 overflow-hidden rounded-3xl shadow-card" aria-roledescription="carousel" aria-label="{{ __('Highlights') }}">
    <div class="relative h-[440px] sm:h-[400px]" @pointerdown="dragStart($event)" @pointerup="dragEnd($event)">
        @foreach ($slides as $i => $slide)
            <article x-show="index === {{ $i }}" @if($i > 0) x-cloak @endif
                     x-transition:enter="transition duration-700 ease-out" x-transition:enter-start="opacity-0 scale-[1.02]" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition duration-500 ease-in absolute inset-0" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                     class="absolute inset-0" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}">
                @if ($slide->image_url)
                    <img src="{{ $slide->image_url }}" alt="" class="absolute inset-0 size-full object-cover">
                    <div class="absolute inset-0 bg-linear-to-r from-black/80 via-black/50 to-black/10"></div>
                @else
                    <div class="absolute inset-0 bg-linear-to-br {{ $themes[$slide->theme] ?? $themes['accent'] }}"></div>
                    {{-- decorative shapes --}}
                    <div class="pointer-events-none absolute -end-24 -top-24 size-96 rounded-full bg-white/15 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-32 end-1/4 size-80 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute inset-0 opacity-[0.12] [background-image:radial-gradient(white_1px,transparent_1px)] [background-size:22px_22px]"></div>
                    <i class="ri-graduation-cap-line pointer-events-none absolute -end-6 -bottom-12 hidden text-[260px] leading-none text-white/10 md:block"></i>
                @endif
                <div class="relative z-10 flex h-full max-w-2xl flex-col justify-center px-7 py-10 text-white sm:px-12">
                    @if ($slide->eyebrow)
                        <span class="mb-4 inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-caption-1-semibold uppercase tracking-wider ring-1 ring-white/25 backdrop-blur"><span class="size-1.5 rounded-full bg-white"></span>{{ $slide->eyebrow }}</span>
                    @endif
                    <h2 class="text-display-4-bold sm:text-display-3-bold">{{ $slide->title }}</h2>
                    @if ($slide->subtitle)<p class="mt-4 text-headline-regular text-white/85">{{ $slide->subtitle }}</p>@endif
                    @if ($slide->button_label || $slide->secondary_label)
                        <div class="mt-7 flex flex-wrap gap-2">
                            @if ($slide->button_label && $slide->button_url)
                                <x-ui.button :href="$slide->button_url" variant="secondary" iconRight="ri-arrow-right-line">{{ $slide->button_label }}</x-ui.button>
                            @endif
                            @if ($slide->secondary_label && $slide->secondary_url)
                                <x-ui.button :href="$slide->secondary_url" variant="ghost" class="!bg-white/15 !text-white hover:!bg-white/25">{{ $slide->secondary_label }}</x-ui.button>
                            @endif
                        </div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @if ($slides->count() > 1)
        <div class="absolute inset-x-0 bottom-0 z-20 flex items-center justify-between gap-3 px-7 pb-5 sm:px-12">
            <div class="flex items-center gap-2">
                @foreach ($slides as $i => $slide)
                    <button type="button" @click="go({{ $i }})" class="relative h-1.5 overflow-hidden rounded-full bg-white/30 transition-all duration-300" :class="index === {{ $i }} ? 'w-10' : 'w-4 hover:bg-white/50'" aria-label="{{ __('Slide :n', ['n' => $i + 1]) }}">
                        <span class="absolute inset-y-0 start-0 rounded-full bg-white" :style="index === {{ $i }} ? `width: ${progress}%` : 'width: 0'"></span>
                    </button>
                @endforeach
            </div>
            <div class="flex gap-1.5">
                <button type="button" @click="prev()" class="flex size-9 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white/25" aria-label="{{ __('Previous') }}"><i class="ri-arrow-left-s-line text-[20px] rtl:-scale-x-100"></i></button>
                <button type="button" @click="next()" class="flex size-9 items-center justify-center rounded-full bg-white/15 text-white ring-1 ring-white/25 backdrop-blur hover:bg-white/25" aria-label="{{ __('Next') }}"><i class="ri-arrow-right-s-line text-[20px] rtl:-scale-x-100"></i></button>
            </div>
        </div>
    @endif
</section>
