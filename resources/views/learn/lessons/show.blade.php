@php use App\Support\Markdown; @endphp
<x-layouts.app :title="$lesson->title.' · '.$course->title" width="max-w-7xl">
    <div class="grid gap-6 lg:grid-cols-[300px_1fr]" x-data="{ outline: false }">
        {{-- Outline --}}
        <aside class="lg:order-1">
            <div class="lg:sticky lg:top-20">
                <x-ui.card :padding="false">
                    <div class="border-b border-separator-border px-4 py-3">
                        <a href="{{ route('courses.show', $course) }}" class="flex items-center gap-1 text-caption-1-medium text-text-tertiary hover:text-text-primary"><i class="ri-arrow-left-line rtl:-scale-x-100"></i>{{ __('Back to course') }}</a>
                        <h2 class="mt-1 line-clamp-2 text-headline-semibold text-text-primary">{{ $course->title }}</h2>
                        @if ($enrollment)<x-ui.progress :value="$enrollment->fresh()->progress" show-value class="mt-3" size="sm" />@endif
                        <button type="button" class="mt-3 flex w-full items-center justify-between gap-2 rounded-lg bg-background-tertiary-default px-3 py-2 text-body-2-medium text-text-primary lg:hidden"
                                @click="outline = ! outline" :aria-expanded="outline" aria-controls="lesson-outline">
                            {{ __('Course contents') }}
                            <i class="ri-arrow-down-s-line text-[18px] transition-transform duration-300" :class="outline && 'rotate-180'" aria-hidden="true"></i>
                        </button>
                    </div>
                    <nav id="lesson-outline" :class="outline || 'max-lg:hidden'" class="relative max-h-[60vh] overflow-y-auto py-2 lg:max-h-[calc(100vh-14rem)]"
                         x-init="const current = $el.querySelector('[aria-current]'); if (current) $el.scrollTop = current.offsetTop - $el.clientHeight / 2" aria-label="{{ __('Course contents') }}">
                        @foreach ($course->chapters as $chapter)
                            <p class="px-4 pt-3 pb-1 text-caption-1-semibold uppercase tracking-wide text-text-tertiary">{{ $chapter->title }}</p>
                            @foreach ($chapter->lessons as $item)
                                @php
                                    $done = $completed->contains($item->id);
                                    $current = $item->id === $lesson->id;
                                    $itemOpensAt = $opensAt($item);
                                    $isLocked = $locked($item);
                                    $accessible = ! $isLocked && ($enrollment || $isInstructor || $item->include_in_preview);
                                @endphp
                                <a @if($accessible) href="{{ route('lessons.show', [$course, $item]) }}" @endif @if($current) aria-current="page" @endif
                                   @class(['mx-2 flex items-center gap-2 rounded-lg px-2 py-1.5 text-body-2-medium',
                                           'bg-background-tertiary-default text-text-primary' => $current,
                                           'text-text-secondary hover:bg-background-secondary-hover' => ! $current && $accessible,
                                           'cursor-not-allowed text-text-disabled' => ! $accessible])>
                                    <i @class(['text-[16px] leading-none shrink-0',
                                               'ri-checkbox-circle-fill text-state-success-base' => $done,
                                               'ri-time-line' => ! $done && $itemOpensAt,
                                               'ri-lock-line' => ! $done && ! $itemOpensAt && ! $accessible,
                                               'ri-circle-line text-foreground-icon-quaternary' => ! $done && $accessible])></i>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate">{{ $item->title }}</span>
                                        @if ($itemOpensAt)<x-release-label :at="$itemOpensAt" class="block truncate text-caption-1-regular" />@endif
                                    </span>
                                </a>
                            @endforeach
                        @endforeach
                    </nav>
                </x-ui.card>
            </div>
        </aside>

        {{-- Content --}}
        <article class="order-1 flex min-w-0 flex-col gap-5 lg:order-2">
            <div class="flex flex-col gap-2">
                <x-ui.breadcrumb :items="[$course->title => route('courses.show', $course), $lesson->chapter->title => null, $lesson->title => null]" />
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h1 class="text-title-2-semibold text-text-primary">{{ $lesson->title }}</h1>
                    @if ($isInstructor)
                        <x-ui.button :href="route('studio.lessons.edit', $lesson)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit lesson') }}</x-ui.button>
                    @endif
                </div>
                @if (! $enrollment && $lesson->include_in_preview && ! $isInstructor)
                    <x-ui.notification type="info">{{ __('You are viewing a free preview. Enroll to access all lessons and track your progress.') }}</x-ui.notification>
                @endif
            </div>

            <x-video-player :url="$lesson->video_url" :title="$lesson->title" />

            @if ($package = $lesson->package)
                @include('learn.lessons._package', ['package' => $package, 'attempt' => $packageAttempt, 'tracked' => (bool) auth()->user()])
            @endif

            @if ($lesson->body)
                <x-ui.card><div class="prose-lms">{!! $lesson->body_html !!}</div></x-ui.card>
            @endif

            @if ($lesson->attachment_url)
                <a href="{{ $lesson->attachment_url }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-3 shadow-xs hover:bg-background-primary-hover">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-file-upload-icon-background text-file-upload-icon-foreground"><i class="ri-attachment-2 text-[20px]"></i></span>
                    <span class="min-w-0 flex-1"><span class="block truncate text-body-medium text-text-primary">{{ $lesson->attachment_name ?? __('Attachment') }}</span><span class="text-caption-1-regular text-text-tertiary">{{ __('Download resource') }}</span></span>
                    <i class="ri-download-2-line text-foreground-icon-secondary"></i>
                </a>
            @endif

            @if ($lesson->quiz && ($enrollment || $isInstructor))
                <x-ui.card :title="$lesson->quiz->title" :description="__('Quiz')">
                    <x-slot:actions><x-ui.chip color="purple" icon="ri-file-list-3-line">{{ __('Quiz') }}</x-ui.chip></x-slot:actions>
                    <div class="flex flex-col gap-3">
                        @if ($quizSubmissions->isNotEmpty())
                            @php $best = $quizSubmissions->sortByDesc('percentage')->first(); @endphp
                            <p class="text-body-regular text-text-secondary">{{ __('Best score: :score% · Attempts: :count', ['score' => round($best->percentage), 'count' => $quizSubmissions->count()]) }}</p>
                        @endif
                        <div class="flex gap-2">
                            <x-ui.button :href="route('quizzes.show', ['quiz' => $lesson->quiz, 'return' => request()->getRequestUri()])" icon="ri-play-line">{{ $quizSubmissions->isEmpty() ? __('Start quiz') : __('Open quiz') }}</x-ui.button>
                        </div>
                    </div>
                </x-ui.card>
            @endif

            @if ($lesson->assignment && ($enrollment || $isInstructor))
                @include('learn.assignments._panel', ['assignment' => $lesson->assignment, 'submission' => $assignmentSubmission, 'lessonId' => $lesson->id])
            @endif

            @if ($isInstructor && $lesson->instructor_notes)
                <x-ui.card :title="__('Instructor notes')">
                    <div class="prose-lms">{!! Markdown::render($lesson->instructor_notes) !!}</div>
                </x-ui.card>
            @endif

            {{-- Navigation & completion: stays at the bottom of the screen while the lesson is read --}}
            @if ($previous || $next || $enrollment)
            @php
                $packageCompletes = (bool) $lesson->package?->auto_complete;
                // A next lesson that is not released yet shows when it opens instead of a link.
                $nextOpensAt = $next ? $opensAt($next) : null;
            @endphp
            <div data-bottom-bar x-data="{ done: false }" @package-completed.window="done = true" class="sticky bottom-3 z-20 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-border-button-default bg-background-primary-default/90 p-2 shadow-dropdown backdrop-blur">
                <div>
                    @if ($previous)
                        <x-ui.button :href="route('lessons.show', [$course, $previous])" variant="secondary" icon="ri-arrow-left-line">{{ __('Previous') }}</x-ui.button>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($enrollment)
                        @if ($isComplete)
                            <x-ui.chip color="green" size="subtle" icon="ri-check-line">{{ __('Completed') }}</x-ui.chip>
                            <x-ui.confirm-form :action="route('lessons.incomplete', [$course, $lesson])" method="DELETE">
                                <x-ui.button variant="ghost" size="small">{{ __('Mark as incomplete') }}</x-ui.button>
                            </x-ui.confirm-form>
                        @elseif ($packageCompletes)
                            <x-ui.chip x-cloak x-show="done" color="green" size="subtle" icon="ri-check-line">{{ __('Completed') }}</x-ui.chip>
                            <span x-show="! done" class="px-2 text-caption-1-regular text-text-tertiary">{{ __('Finish the interactive content to complete this lesson.') }}</span>
                        @elseif (! $lesson->quiz_id && ! $lesson->assignment_id)
                            <x-ui.confirm-form :action="route('lessons.complete', [$course, $lesson])">
                                @if ($next && ! $nextOpensAt)<input type="hidden" name="next" value="1">@endif
                                <x-ui.button icon="ri-check-line">{{ $next && ! $nextOpensAt ? __('Complete & continue') : __('Mark as complete') }}</x-ui.button>
                            </x-ui.confirm-form>
                        @endif
                    @endif
                    @if ($nextOpensAt)
                        <x-ui.chip size="subtle" icon="ri-time-line">{{ __('Next lesson') }} · <x-release-label :at="$nextOpensAt" /></x-ui.chip>
                    @elseif ($next && ($isComplete || ! $enrollment || ! $course->enforce_lesson_completion))
                        <x-ui.button :href="route('lessons.show', [$course, $next])" variant="secondary" iconRight="ri-arrow-right-line">{{ __('Next') }}</x-ui.button>
                    @elseif ($next && $packageCompletes)
                        <x-ui.button x-cloak x-show="done" :href="route('lessons.show', [$course, $next])" iconRight="ri-arrow-right-line">{{ __('Next') }}</x-ui.button>
                    @endif
                </div>
            </div>
            @endif

            @if ($enrollment)
                <x-ui.card :title="__('My notes')" :description="__('Private notes, only visible to you.')">
                    <form data-unsaved method="POST" action="{{ route('lessons.note', [$course, $lesson]) }}" class="flex flex-col gap-3">
                        @csrf @method('PUT')
                        <x-ui.textarea name="note" rows="4" :value="$note" :placeholder="__('Write something to remember…')" />
                        <div><x-ui.button variant="secondary" size="small" icon="ri-save-line">{{ __('Save note') }}</x-ui.button></div>
                    </form>
                </x-ui.card>
            @endif

            @if ($canDiscuss)
                @include('learn.lessons._questions')
            @endif
        </article>
    </div>
</x-layouts.app>
