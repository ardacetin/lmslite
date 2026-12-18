{{-- SCORM / H5P player. Progress is saved for signed-in learners; guests on a preview lesson can only try it. --}}
@php
    $trackUrl = $tracked ? route('lessons.package.track', [$course, $lesson]) : null;
    $messages = ['completed' => __('Lesson completed.'), 'failed' => __('Your result could not be saved. Check your connection and try again.')];
    $status = $attempt ? ['label' => $attempt->statusLabel(), 'color' => $attempt->statusColor(), 'score' => $attempt->score] : null;
    $colors = ['green' => 'bg-status-lime-background text-status-lime-text', 'red' => 'bg-status-rose-background text-status-rose-text',
               'orange' => 'bg-status-orange-background text-status-orange-text', 'neutral' => 'bg-background-tertiary-default text-text-secondary'];
    $labels = ['completed' => __('Completed'), 'passed' => __('Passed'), 'failed' => __('Failed'), 'incomplete' => __('In progress'), 'not_attempted' => __('Not started')];
    $statusColors = ['completed' => 'green', 'passed' => 'green', 'failed' => 'red', 'incomplete' => 'orange', 'not_attempted' => 'neutral'];
@endphp
<section class="flex flex-col gap-2" aria-label="{{ __('Interactive content') }}"
         x-data="{ status: @js($status), labels: @js($labels), statusColors: @js($statusColors), colors: @js($colors) }"
         @package-progress.window="status = { label: labels[$event.detail.status] ?? $event.detail.statusLabel, color: statusColors[$event.detail.status] ?? 'neutral', score: $event.detail.score }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <x-ui.chip color="purple" icon="{{ $package->isH5p() ? 'ri-puzzle-line' : 'ri-stack-line' }}">{{ $package->typeLabel() }}</x-ui.chip>
            <template x-if="status">
                <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-caption-1-medium" :class="colors[status.color] ?? colors.neutral">
                    <span x-text="status.label"></span><template x-if="status.score !== null && status.score !== undefined"><span x-text="'· ' + Math.round(status.score) + '%'"></span></template>
                </span>
            </template>
        </div>
        @unless ($tracked)
            <span class="text-caption-1-regular text-text-tertiary">{{ __('Sign in to save your progress.') }}</span>
        @endunless
    </div>

    @if ($package->isScorm())
        <div x-data="scormPlayer(@js(['version' => $package->type, 'launchUrl' => $package->launchUrl(), 'data' => $scormData, 'trackUrl' => $trackUrl, 'csrf' => csrf_token(), 'messages' => $messages]))"
             class="relative overflow-hidden rounded-2xl border border-border-button-default bg-background-primary-default shadow-xs">
            <iframe x-ref="frame" title="{{ $package->title ?: $lesson->title }}" class="block h-[75vh] min-h-[480px] w-full bg-white" :class="fullscreen && '!h-screen'"
                    allow="fullscreen; autoplay; clipboard-write" allowfullscreen @load="loaded = true"></iframe>
            <div x-show="! loaded" class="absolute inset-0 flex items-center justify-center bg-background-primary-default">
                <div class="flex flex-col items-center gap-2 text-text-tertiary"><i class="ri-loader-4-line animate-spin text-[28px]" aria-hidden="true"></i><span class="text-caption-1-regular">{{ __('Loading content…') }}</span></div>
            </div>
            <button type="button" @click="toggleFullscreen()" class="absolute end-2 bottom-2 flex size-9 items-center justify-center rounded-lg bg-black/55 text-white backdrop-blur hover:bg-black/70 focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:outline-none"
                    :aria-label="fullscreen ? @js(__('Exit full screen')) : @js(__('Full screen'))">
                <i class="text-[18px]" :class="fullscreen ? 'ri-fullscreen-exit-line' : 'ri-fullscreen-line'" aria-hidden="true"></i>
            </button>
        </div>
    @else
        <div x-data="h5pPlayer(@js(['id' => $package->id, 'baseUrl' => $package->baseUrl(), 'trackUrl' => $trackUrl, 'csrf' => csrf_token(), 'messages' => $messages]))"
             class="overflow-hidden rounded-2xl border border-border-button-default bg-white p-2 shadow-xs">
            <div x-show="loading" class="flex flex-col gap-3 p-4" aria-hidden="true">
                <div class="h-6 w-1/3 animate-pulse rounded-md bg-background-tertiary-default"></div>
                <div class="h-48 animate-pulse rounded-lg bg-background-tertiary-default"></div>
            </div>
            <div x-show="failed" x-cloak class="p-4"><x-ui.notification type="error">{{ __('The interactive content could not be loaded.') }}</x-ui.notification></div>
            <div x-ref="target"></div>
        </div>
    @endif
</section>
