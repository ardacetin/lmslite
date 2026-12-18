@php use App\Support\Markdown; @endphp
@php $seoAbout = $course->short_introduction ?: (string) Markdown::html($course->description); @endphp
<x-layouts.app :title="$course->title" :description="$seoAbout" :og-image="$course->image_url" :noindex="! $course->published">
    @push('head')
        @php $ratingCount = $course->show_rating && $course->rating > 0 ? $course->reviews->whereNotNull('rating')->count() : 0; @endphp
        <script type="application/ld+json">{!! \App\Support\Seo::jsonLd(array_filter([
            '@type' => 'Course',
            'name' => $course->title,
            'description' => \App\Support\Seo::description($seoAbout, $course->title),
            'url' => route('courses.show', $course),
            'image' => \App\Support\Seo::image($course->image_url),
            'inLanguage' => str_replace('_', '-', app()->getLocale()),
            'provider' => \App\Support\Seo::organization(),
            'instructor' => $course->show_instructors ? $course->instructors->map(fn ($i) => ['@type' => 'Person', 'name' => $i->name])->all() ?: null : null,
            'aggregateRating' => $ratingCount > 0
                ? ['@type' => 'AggregateRating', 'ratingValue' => round($course->rating, 1), 'bestRating' => 5, 'ratingCount' => $ratingCount] : null,
        ])) !!}</script>
    @endpush
    <x-ui.breadcrumb :items="[__('Courses') => route('courses.index'), $course->title => null]" class="mb-4" />

    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="flex min-w-0 flex-col gap-6">
            <section class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($course->category)<x-ui.chip color="blue">{{ $course->category->name }}</x-ui.chip>@endif
                    @if ($course->upcoming)<x-ui.chip color="yellow">{{ __('Upcoming') }}</x-ui.chip>@endif
                    @unless ($course->published)<x-ui.chip :color="$course->status->color()">{{ $course->status->label() }}</x-ui.chip>@endunless
                    @foreach ($course->tags ?? [] as $tag)<x-ui.chip>#{{ $tag }}</x-ui.chip>@endforeach
                </div>
                <h1 class="text-title-1-semibold text-text-primary">{{ $course->title }}</h1>
                @if ($course->short_introduction)<p class="text-headline-regular text-text-secondary">{{ $course->short_introduction }}</p>@endif
                @if ($course->show_instructors || $course->show_lesson_count || $course->show_learner_count || ($course->show_rating && $course->rating > 0))
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-body-medium text-text-secondary">
                    @if ($course->show_instructors)
                        <span class="flex items-center gap-2">
                            <span class="flex -space-x-1.5 rtl:space-x-reverse">@foreach ($course->instructors as $instructor)<x-ui.avatar :user="$instructor" size="sm" class="ring-2 ring-background-full" />@endforeach</span>
                            @foreach ($course->instructors as $instructor)<a href="{{ route('profile.show', $instructor) }}" class="hover:text-text-primary">{{ $instructor->name }}</a>@if (! $loop->last), @endif @endforeach
                        </span>
                    @endif
                    @if ($course->show_lesson_count)<span class="flex items-center gap-1"><i class="ri-book-2-line"></i>{{ trans_choice(':count lesson|:count lessons', $course->lessons_count) }}</span>@endif
                    @if ($course->show_learner_count)<span class="flex items-center gap-1"><i class="ri-user-line"></i>{{ trans_choice(':count learner|:count learners', $course->enrollments_count) }}</span>@endif
                    @if ($course->show_rating && $course->rating > 0)<span class="flex items-center gap-1"><x-ui.rating :value="$course->rating" /> {{ number_format($course->rating, 1) }}</span>@endif
                </div>
                @endif
            </section>

            @if (Markdown::videoSource($course->video_link))
                <x-video-player :url="$course->video_link" :title="$course->title" lazy />
            @elseif ($course->image_url)
                <img src="{{ $course->image_url }}" alt="" class="aspect-video w-full rounded-2xl border border-border-button-default object-cover">
            @endif

            {{-- Only the course team and enrolled learners get $announcements. --}}
            @if ($announcements && ($announcements->isNotEmpty() || $canEdit))
                <x-ui.card :title="__('Announcements')">
                    <x-slot:actions>
                        @if ($canEdit)<x-ui.button :href="route('studio.courses.announcements.create', $course)" variant="secondary" size="small" icon="ri-add-line">{{ __('New announcement') }}</x-ui.button>@endif
                        @if ($announcements->isNotEmpty())<x-ui.button :href="route('courses.announcements', $course)" variant="ghost" size="small" iconRight="ri-arrow-right-line">{{ __('View all') }}</x-ui.button>@endif
                    </x-slot:actions>
                    @forelse ($announcements as $announcement)
                        <a href="{{ $announcement->url() }}" class="-mx-2 flex items-start gap-3 rounded-lg px-2 py-2 hover:bg-background-secondary-hover">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-status-yellow-background text-status-yellow-text"><i class="ri-megaphone-line"></i></span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-body-medium text-text-primary">{{ $announcement->title }}</span>
                                <span class="line-clamp-2 text-body-2-regular text-text-secondary">{{ \Illuminate\Support\Str::limit(\App\Support\RichText::text($announcement->body), 180) }}</span>
                                <span class="text-caption-1-regular text-text-tertiary">{{ $announcement->created_at->translatedFormat('d M Y') }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="text-body-regular text-text-tertiary">{{ __('No announcements yet.') }}</p>
                    @endforelse
                </x-ui.card>
            @endif

            @if ($course->description)
                <x-ui.card :title="__('About this course')">
                    <div class="prose-lms">{!! Markdown::render($course->description) !!}</div>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Curriculum')" :description="trans_choice(':count chapter|:count chapters', $course->chapters->count()).' · '.trans_choice(':count lesson|:count lessons', $course->lessons_count)" :padding="false">
                @forelse ($course->chapters as $chapter)
                    <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }" class="border-b border-separator-border last:border-0">
                        <button type="button" @click="open = !open" class="flex w-full items-center justify-between gap-3 px-4 py-3 text-start hover:bg-background-secondary-hover">
                            <span class="text-body-semibold text-text-primary">{{ $chapter->title }}</span>
                            <span class="flex items-center gap-2 text-caption-1-medium text-text-tertiary">{{ trans_choice(':count lesson|:count lessons', $chapter->lessons->count()) }}<i class="ri-arrow-down-s-line text-[18px] transition-transform" :class="open && 'rotate-180'"></i></span>
                        </button>
                        <ul x-show="open" x-collapse class="pb-2">
                            @foreach ($chapter->lessons as $lesson)
                                @php
                                    $done = $completed->contains($lesson->id);
                                    $lessonOpensAt = $opensAt($lesson);
                                    // Before enrolling, a "days after enrolling" rule has no date yet.
                                    $releaseDays = ! $enrollment && $lessonOpensAt ? ($lesson->releaseRule()['days'] ?? null) : null;
                                    $canOpen = ! $lessonOpensAt && ($enrollment || $canEdit || $lesson->include_in_preview);
                                @endphp
                                <li>
                                    <a @if($canOpen) href="{{ route('lessons.show', [$course, $lesson]) }}" @endif @class(['flex items-center gap-3 px-4 py-2 text-body-regular', 'text-text-primary hover:bg-background-secondary-hover' => $canOpen, 'text-text-tertiary cursor-default' => ! $canOpen])>
                                        <i @class(['text-[18px] leading-none', 'ri-checkbox-circle-fill text-state-success-base' => $done, 'ri-play-circle-line text-foreground-icon-tertiary' => ! $done && $canOpen, 'ri-time-line text-foreground-icon-quaternary' => ! $done && $lessonOpensAt, 'ri-lock-line text-foreground-icon-quaternary' => ! $done && ! $canOpen && ! $lessonOpensAt])></i>
                                        <span class="flex-1 truncate">{{ $lesson->title }}</span>
                                        @if ($releaseDays)
                                            <span class="shrink-0 text-caption-1-regular text-text-tertiary">{{ trans_choice(':count day after enrolling|:count days after enrolling', $releaseDays) }}</span>
                                        @elseif ($lessonOpensAt)
                                            <x-release-label :at="$lessonOpensAt" class="shrink-0 text-caption-1-regular text-text-tertiary" />
                                        @endif
                                        @if ($lesson->quiz_id)<x-ui.chip color="purple">{{ __('Quiz') }}</x-ui.chip>@endif
                                        @if ($lesson->assignment_id)<x-ui.chip color="cyan">{{ __('Assignment') }}</x-ui.chip>@endif
                                        @if ($lesson->include_in_preview && ! $enrollment)<x-ui.chip color="green">{{ __('Preview') }}</x-ui.chip>@endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <x-ui.empty icon="ri-list-check" :title="__('No lessons yet')" />
                @endforelse
            </x-ui.card>

            {{-- Star ratings and written reviews are separate: each has its own switch in the course settings. --}}
            @php $written = $course->reviews->filter(fn ($r) => filled($r->review)); @endphp
            {{-- Visitors only see the card when there are reviews to show; the form is for enrolled learners. --}}
            @if ($course->show_reviews || ($enrollment && ($course->ratings_open || $course->reviews_open)))
            <x-ui.card :title="$course->reviews_open || $course->show_reviews ? __('Reviews') : __('Rating')" :description="$course->show_reviews && $written->count() ? trans_choice(':count review|:count reviews', $written->count()) : null">
                @if (! $course->ratings_open && ! $course->reviews_open)
                    <p class="mb-4 flex items-center gap-2 text-body-regular text-text-tertiary"><i class="ri-chat-off-line"></i>{{ __('This course is closed to new ratings and reviews.') }}</p>
                @elseif ($enrollment)
                    <form method="POST" action="{{ route('courses.reviews.store', $course) }}" x-data="{ rating: {{ $myReview->rating ?? 0 }} }" class="mb-5 flex flex-col gap-3 rounded-2lg bg-background-secondary-default p-3">
                        @csrf
                        <span class="text-body-medium text-text-primary">
                            @if (! $course->reviews_open){{ $myReview?->rating ? __('Update your rating') : __('Rate this course') }}
                            @elseif (! $course->ratings_open){{ $myReview?->review ? __('Update your review') : __('Write a review') }}
                            @else{{ $myReview ? __('Update your review') : __('Rate this course') }}@endif
                        </span>
                        @if ($course->ratings_open)
                            <div class="flex items-center gap-1" role="radiogroup" aria-label="{{ __('Rating') }}">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" @click="rating = {{ $i }}" role="radio" :aria-checked="(rating === {{ $i }}).toString()" aria-label="{{ trans_choice(':count star|:count stars', $i) }}" class="text-[22px] leading-none" :class="rating >= {{ $i }} ? 'text-yellow-500' : 'text-foreground-icon-quaternary'"><i :class="rating >= {{ $i }} ? 'ri-star-fill' : 'ri-star-line'"></i></button>
                                @endfor
                                <input type="hidden" name="rating" :value="rating || ''">
                            </div>
                            @error('rating')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                        @endif
                        @if ($course->reviews_open)
                            <x-ui.textarea name="review" rows="3" :value="$myReview?->review" :placeholder="__('What did you think?')" />
                        @endif
                        <div><x-ui.button size="small">{{ $course->reviews_open ? __('Submit review') : __('Submit rating') }}</x-ui.button></div>
                    </form>
                @endif
                @if ($course->show_reviews)
                <div class="flex flex-col divide-y divide-separator-border">
                    @forelse ($written as $review)
                        <div class="flex gap-3 py-3 first:pt-0">
                            <x-ui.avatar :user="$review->user" />
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="text-body-medium text-text-primary">{{ $review->user->name }}</span>
                                    @if ($review->rating && $course->show_rating)<x-ui.rating :value="$review->rating" />@endif
                                    <span class="text-caption-1-regular text-text-tertiary">{{ $review->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="mt-1 text-body-regular text-text-secondary">{{ $review->review }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-body-regular text-text-tertiary">{{ __('No reviews yet.') }}</p>
                    @endforelse
                </div>
                @endif
            </x-ui.card>
            @endif

            @if ($course->relatedCourses->isNotEmpty())
                <section>
                    <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Related courses') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">@foreach ($course->relatedCourses as $related)<x-course-card :course="$related" />@endforeach</div>
                </section>
            @endif

            {{-- Phones: the main action stays in reach while the page is read (the side card comes after all the content there). --}}
            @if (($enrollment && $resume) || (! $enrollment && ($canEnroll || ! auth()->check())))
                <div data-bottom-bar class="sticky bottom-3 z-20 flex items-center gap-3 rounded-2xl border border-border-button-default bg-background-primary-default/90 p-2 ps-4 shadow-dropdown backdrop-blur lg:hidden">
                    <p class="min-w-0 flex-1 truncate text-body-2-semibold text-text-primary">{{ $course->title }}</p>
                    @if ($enrollment)
                        <x-ui.button :href="route('lessons.show', [$course, $resume])" icon="ri-play-fill">{{ $enrollment->progress > 0 ? __('Continue learning') : __('Start learning') }}</x-ui.button>
                    @elseif ($canEnroll)
                        <form method="POST" action="{{ route('courses.enroll', $course) }}">@csrf
                            <x-ui.button icon="ri-user-add-line">{{ __('Enroll now') }}</x-ui.button>
                        </form>
                    @else
                        <x-ui.button :href="route('login')" icon="ri-login-box-line">{{ __('Log in to enroll') }}</x-ui.button>
                    @endif
                </div>
            @endif
        </div>

        <aside class="flex flex-col gap-4 lg:sticky lg:top-20 lg:self-start">
            <x-ui.card>
                <div class="flex flex-col gap-3">
                    @if ($enrollment)
                        <x-ui.progress :value="$enrollment->progress" :label="__('Your progress')" show-value />
                        @if ($resume)
                            <x-ui.button :href="route('lessons.show', [$course, $resume])" icon="ri-play-fill" class="w-full">{{ $enrollment->progress > 0 ? __('Continue learning') : __('Start learning') }}</x-ui.button>
                        @endif
                        @if ($enrollment->completed_at)
                            <x-ui.notification type="success">{{ __('You completed this course on :date.', ['date' => $enrollment->completed_at->translatedFormat('d M Y')]) }}</x-ui.notification>
                        @endif
                    @elseif ($canEnroll)
                        <form method="POST" action="{{ route('courses.enroll', $course) }}">@csrf
                            <x-ui.button icon="ri-user-add-line" class="w-full">{{ __('Enroll now') }}</x-ui.button>
                        </form>
                        <p class="text-center text-caption-1-regular text-text-tertiary">{{ __('Free — learn at your own pace.') }}</p>
                    @elseif (! auth()->check())
                        <x-ui.button :href="route('login')" icon="ri-login-box-line" class="w-full">{{ __('Log in to enroll') }}</x-ui.button>
                    @elseif ($course->upcoming)
                        <x-ui.notification type="info">{{ __('This course is coming soon.') }}</x-ui.notification>
                    @elseif ($course->disable_self_learning)
                        <x-ui.notification type="info">{{ __('This course is available through batches only.') }}</x-ui.notification>
                    @endif

                    @if ($canEdit)
                        <x-ui.button :href="route('studio.courses.edit', $course)" variant="secondary" icon="ri-edit-line" class="w-full">{{ __('Edit course') }}</x-ui.button>
                    @endif
                    @if ($lmsSettings['points_enabled'] && ($enrollment || $canEdit))
                        <x-ui.button :href="route('courses.leaderboard', $course)" variant="secondary" icon="ri-trophy-line" class="w-full">{{ __('Course leaderboard') }}</x-ui.button>
                    @endif

                    <ul class="mt-1 flex flex-col gap-2 text-body-2-medium text-text-secondary">
                        @if ($course->show_lesson_count)<li class="flex items-center gap-2"><i class="ri-book-2-line text-foreground-icon-tertiary"></i>{{ trans_choice(':count lesson|:count lessons', $course->lessons_count) }}</li>@endif
                        @if ($course->enable_certification)<li class="flex items-center gap-2"><i class="ri-award-line text-foreground-icon-tertiary"></i>{{ $course->evaluation_required ? __('Certificate after evaluation') : __('Certificate on completion') }}</li>@endif
                        @if ($course->enforce_lesson_completion)<li class="flex items-center gap-2"><i class="ri-list-ordered text-foreground-icon-tertiary"></i>{{ __('Lessons unlock in order') }}</li>@endif
                    </ul>
                </div>
            </x-ui.card>

            @if ($missingPrerequisites->isNotEmpty() && ! $course->upcoming && ! $course->disable_self_learning)
                <x-ui.card :title="__('Complete these courses first')" :description="__('This course builds on them. You can enroll once you have completed them.')">
                    <ul class="flex flex-col gap-3">
                        @foreach ($missingPrerequisites as $prerequisite)
                            <li class="flex flex-col gap-1.5">
                                <a href="{{ route('courses.show', $prerequisite) }}" class="flex items-center gap-2 text-body-medium text-text-primary hover:underline"><i class="ri-book-open-line text-foreground-icon-tertiary" aria-hidden="true"></i><span class="truncate">{{ $prerequisite->title }}</span></a>
                                @if ($prerequisiteProgress->has($prerequisite->id))
                                    <x-ui.progress :value="$prerequisiteProgress[$prerequisite->id]" size="sm" show-value />
                                @else
                                    <span class="text-caption-1-regular text-text-tertiary">{{ __('Not started') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            @endif

            @if ($certificate)
                <x-ui.card>
                    <div class="flex flex-col items-center gap-2 text-center">
                        <span class="flex size-10 items-center justify-center rounded-full bg-status-yellow-background text-status-yellow-text"><i class="ri-award-fill text-[20px]"></i></span>
                        <p class="text-body-medium text-text-primary">{{ __('You earned a certificate!') }}</p>
                        <x-ui.button :href="route('certificates.show', $certificate)" variant="secondary" size="small">{{ __('View certificate') }}</x-ui.button>
                    </div>
                </x-ui.card>
            @elseif ($upcomingRequest)
                <x-ui.card :title="__('Evaluation scheduled')">
                    <p class="text-body-regular text-text-secondary">{{ $upcomingRequest->date->translatedFormat('l, d M Y') }} · {{ substr($upcomingRequest->start_time, 0, 5) }}–{{ substr($upcomingRequest->end_time, 0, 5) }}</p>
                    @if ($upcomingRequest->meeting_link)<a href="{{ $upcomingRequest->meeting_link }}" target="_blank" rel="noopener" class="mt-2 inline-flex text-body-medium text-accent-600 hover:underline">{{ __('Join meeting') }}</a>@endif
                    <x-ui.confirm-form :action="route('evaluations.cancel', $upcomingRequest)" :confirm="__('Cancel this evaluation?')" class="mt-3 block">
                        <x-ui.button variant="secondary" size="small">{{ __('Cancel') }}</x-ui.button>
                    </x-ui.confirm-form>
                </x-ui.card>
            @elseif ($canRequestEvaluation)
                <x-ui.card :title="__('Get certified')" :description="__('Book an evaluation with :name to earn your certificate.', ['name' => $course->evaluator?->name])">
                    <x-ui.button :href="route('evaluations.create', $course)" icon="ri-calendar-check-line" class="w-full">{{ __('Schedule evaluation') }}</x-ui.button>
                </x-ui.card>
            @endif

            @if ($batches->isNotEmpty())
                <x-ui.card :title="__('Learn with a batch')">
                    <div class="flex flex-col gap-2">
                        @foreach ($batches as $batch)
                            <a href="{{ route('batches.show', $batch) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-body-medium text-text-primary hover:bg-background-secondary-hover">
                                <span class="truncate">{{ $batch->title }}</span>
                                <span class="text-caption-1-medium text-text-tertiary">{{ $batch->start_date->translatedFormat('d M') }}</span>
                            </a>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @if ($enrollment && ! $enrollment->batch_id && ! $course->disable_self_learning)
                <x-ui.confirm-form :action="route('courses.unenroll', $course)" method="DELETE" :confirm="__('Leave this course? Your progress will be kept if you re-enroll.')" class="block text-center">
                    <button type="submit" class="text-caption-1-medium text-text-tertiary hover:text-text-destructive">{{ __('Leave course') }}</button>
                </x-ui.confirm-form>
            @endif
        </aside>
    </div>
</x-layouts.app>
