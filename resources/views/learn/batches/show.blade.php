@php use App\Support\Markdown; @endphp
<x-layouts.app :title="$batch->title" :description="$batch->description">
    <x-ui.page-header :title="$batch->title" :description="$batch->description">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Batches') => route('batches.index'), $batch->title => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($canManage)<x-ui.button :href="route('studio.batches.show', $batch)" variant="secondary" icon="ri-settings-3-line">{{ __('Manage') }}</x-ui.button>@endif
            @if (! $isStudent && ! $canManage)
                @auth
                    @if ($batch->isEnrollmentOpen())
                        <form method="POST" action="{{ route('batches.enroll', $batch) }}">@csrf<x-ui.button icon="ri-user-add-line">{{ __('Join batch') }}</x-ui.button></form>
                    @else
                        <x-ui.chip size="subtle">{{ __('Enrollment closed') }}</x-ui.chip>
                    @endif
                @else
                    <x-ui.button :href="route('login')" icon="ri-login-box-line">{{ __('Log in to join') }}</x-ui.button>
                @endauth
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @error('batch')<x-ui.notification type="error" class="mt-4">{{ $message }}</x-ui.notification>@enderror

    <div class="mt-5 grid gap-3 sm:grid-cols-4">
        <x-ui.stat-card :label="__('Dates')" :value="$batch->start_date->translatedFormat('d M').' – '.$batch->end_date->translatedFormat('d M Y')" icon="ri-calendar-line" class="sm:col-span-2" />
        <x-ui.stat-card :label="__('Format')" :value="$batch->medium->label()" icon="ri-broadcast-line" />
        <x-ui.stat-card :label="__('Seats')" :value="$batch->seat_count ? __(':left left', ['left' => $seatsLeft]) : __('Unlimited')" icon="ri-armchair-line" />
    </div>

    @if ($isMember)
        @php
            $tabs = collect([
                'overview' => __('Overview'),
                'courses' => __('Courses'),
                'schedule' => __('Schedule'),
                'live' => __('Live classes'),
                'assessments' => __('Assessments'),
            ])->map(fn ($label, $key) => ['label' => $label, 'href' => route('batches.show', ['batch' => $batch, 'tab' => $key]), 'active' => $tab === $key])->values()->all();
        @endphp
        <x-ui.tabs :items="$tabs" class="mt-6" />
    @endif

    <div class="mt-5 flex flex-col gap-4">
        @if (! $isMember || $tab === 'overview')
            <div class="grid gap-4 lg:grid-cols-[1fr_300px]">
                <div class="flex flex-col gap-4">
                    @if ($batch->batch_details)
                        <x-ui.card :title="__('About this batch')"><div class="prose-lms">{!! Markdown::render($batch->batch_details) !!}</div></x-ui.card>
                    @endif
                    @if (! $isMember)
                        <x-ui.card :title="__('Courses')" :padding="false">
                            <ul class="divide-y divide-separator-border">
                                @forelse ($batch->courses as $course)
                                    <li class="flex items-center gap-3 px-4 py-3"><i class="ri-book-open-line text-foreground-icon-tertiary"></i><span class="text-body-medium text-text-primary">{{ $course->title }}</span></li>
                                @empty
                                    <li class="px-4 py-3 text-body-regular text-text-tertiary">{{ __('No courses yet.') }}</li>
                                @endforelse
                            </ul>
                        </x-ui.card>
                    @endif
                    @if ($isStudent && $batch->end_date->lte(today()->addDays(7)))
                        <x-ui.card :title="__('Share your feedback')">
                            <form method="POST" action="{{ route('batches.feedback', $batch) }}" class="flex flex-col gap-3">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-3">
                                    @foreach (['content_rating' => __('Content'), 'instructor_rating' => __('Instructors'), 'value_rating' => __('Value')] as $field => $label)
                                        <x-ui.select :name="$field" :label="$label" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" :value="$myFeedback?->$field ?? 5" />
                                    @endforeach
                                </div>
                                <x-ui.textarea name="feedback" :label="__('Comments')" rows="3" :value="$myFeedback?->feedback" />
                                <div><x-ui.button size="small">{{ $myFeedback ? __('Update feedback') : __('Send feedback') }}</x-ui.button></div>
                            </form>
                        </x-ui.card>
                    @endif
                </div>
                <x-ui.card :title="__('Instructors')">
                    <div class="flex flex-col gap-3">
                        @forelse ($batch->instructors as $instructor)
                            <a href="{{ route('profile.show', $instructor) }}" class="flex items-center gap-2"><x-ui.avatar :user="$instructor" /><span class="min-w-0"><span class="block text-body-medium text-text-primary">{{ $instructor->name }}</span>@if($instructor->headline)<span class="block truncate text-caption-1-regular text-text-tertiary">{{ $instructor->headline }}</span>@endif</span></a>
                        @empty
                            <p class="text-body-regular text-text-tertiary">—</p>
                        @endforelse
                    </div>
                    @if ($batch->start_time)
                        <x-ui.divider class="my-4" />
                        <p class="flex items-center gap-2 text-body-2-medium text-text-secondary"><i class="ri-time-line"></i>{{ substr($batch->start_time, 0, 5) }}–{{ substr((string) $batch->end_time, 0, 5) }} · {{ $batch->timezone }}</p>
                    @endif
                </x-ui.card>
            </div>
        @endif

        @if ($isMember && $tab === 'courses')
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($batch->courses as $course)
                    <x-course-card :course="$course" :progress="$isStudent ? ($progress[$course->id] ?? 0) : null" />
                @empty
                    <x-ui.card class="sm:col-span-3"><x-ui.empty :title="__('No courses yet.')" /></x-ui.card>
                @endforelse
            </div>
        @endif

        @if ($isMember && $tab === 'schedule')
            <x-ui.card :padding="false">
                @if ($batch->timetable->isEmpty())
                    <x-ui.empty icon="ri-calendar-line" :title="__('No schedule yet')" />
                @else
                    <x-ui.table>
                        <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Type') }}</th><th>{{ __('Title') }}</th></x-slot:head>
                        @foreach ($batch->timetable as $entry)
                            <tr @class(['opacity-60' => $entry->date->lt(today())])>
                                <td class="whitespace-nowrap">{{ $entry->date->translatedFormat('D, d M') }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ $entry->start_time ? substr($entry->start_time, 0, 5).'–'.substr((string) $entry->end_time, 0, 5) : '—' }}</td>
                                <td><x-ui.chip>{{ $entry->typeLabel() }}</x-ui.chip></td>
                                <td>
                                    @php $ref = $entry->reference; @endphp
                                    @if ($entry->reference_type === 'lesson' && $ref)<a class="text-accent-600 hover:underline" href="{{ route('lessons.show', [$ref->course, $ref]) }}">{{ $entry->displayTitle() }}</a>
                                    @elseif ($entry->reference_type === 'quiz' && $ref)<a class="text-accent-600 hover:underline" href="{{ route('quizzes.show', $ref) }}">{{ $entry->displayTitle() }}</a>
                                    @elseif ($entry->reference_type === 'assignment' && $ref)<a class="text-accent-600 hover:underline" href="{{ route('assignments.show', $ref) }}">{{ $entry->displayTitle() }}</a>
                                    @else {{ $entry->displayTitle() }} @endif
                                    @if ($entry->milestone)<x-ui.chip color="orange" class="ms-1">{{ __('Milestone') }}</x-ui.chip>@endif
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        @endif

        @if ($isMember && $tab === 'live')
            <div class="flex flex-col gap-3">
                @forelse ($batch->liveClasses as $class)
                    <x-ui.card>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-start gap-3">
                                <span class="flex size-11 shrink-0 flex-col items-center justify-center rounded-2lg bg-background-tertiary-default leading-none"><span class="text-caption-2-semibold uppercase text-text-tertiary">{{ $class->starts_at->translatedFormat('M') }}</span><span class="text-headline-semibold text-text-primary">{{ $class->starts_at->format('d') }}</span></span>
                                <div>
                                    <p class="text-body-semibold text-text-primary">{{ $class->title }} @if($class->isLive())<x-ui.chip color="red" icon="ri-record-circle-fill">{{ __('Live') }}</x-ui.chip>@endif</p>
                                    <p class="text-body-2-regular text-text-secondary">{{ $class->starts_at->translatedFormat('l H:i') }} · {{ __(':min min', ['min' => $class->duration]) }} · {{ $class->provider->label() }}@if($class->host) · {{ $class->host->name }}@endif</p>
                                    @if ($class->description)<p class="mt-1 text-body-2-regular text-text-tertiary">{{ $class->description }}</p>@endif
                                </div>
                            </div>
                            <div class="flex shrink-0 gap-2">
                                @if ($class->isUpcoming())
                                    <x-ui.button :href="route('calendar.live-class', $class)" variant="ghost" size="small" icon="ri-calendar-event-line" icon-only>{{ __('Add to calendar') }}</x-ui.button>
                                    @if ($canManage && $class->start_url)<x-ui.button :href="$class->start_url" target="_blank" rel="noopener" variant="secondary" size="small">{{ __('Start') }}</x-ui.button>@endif
                                    @if ($class->join_url)<x-ui.button :href="$class->join_url" target="_blank" rel="noopener" size="small" icon="ri-vidicon-line">{{ __('Join') }}</x-ui.button>@endif
                                @elseif ($class->recording_url)
                                    <x-ui.button :href="$class->recording_url" target="_blank" rel="noopener" variant="secondary" size="small" icon="ri-play-circle-line">{{ __('Recording') }}</x-ui.button>
                                @else
                                    <x-ui.chip>{{ __('Ended') }}</x-ui.chip>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                @empty
                    <x-ui.card><x-ui.empty icon="ri-vidicon-line" :title="__('No live classes scheduled')" /></x-ui.card>
                @endforelse
            </div>
        @endif

        @if ($isMember && $tab === 'assessments')
            <x-ui.card :padding="false">
                @if ($batch->assessments->isEmpty())
                    <x-ui.empty icon="ri-file-list-3-line" :title="__('No assessments yet')" />
                @else
                    <x-ui.table>
                        <x-slot:head><th>{{ __('Title') }}</th><th>{{ __('Type') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                        @foreach ($batch->assessments as $assessment)
                            @php $item = $assessment->assessable; @endphp
                            @continue(! $item)
                            <tr>
                                <td>{{ $item->title }}</td>
                                <td><x-ui.chip :color="$assessment->assessable_type === 'quiz' ? 'purple' : 'cyan'">{{ $assessment->assessable_type === 'quiz' ? __('Quiz') : __('Assignment') }}</x-ui.chip></td>
                                <td>
                                    @if ($assessment->assessable_type === 'quiz')
                                        {{ isset($quizScores[$item->id]) ? '%'.round($quizScores[$item->id]) : __('Not attempted') }}
                                    @else
                                        @php $st = $assignmentStatus[$item->id] ?? null; @endphp
                                        @if ($st)<x-ui.chip :color="$st->color()">{{ $st->label() }}</x-ui.chip>@else {{ __('Not submitted') }} @endif
                                    @endif
                                </td>
                                <td class="text-end"><a href="{{ $assessment->assessable_type === 'quiz' ? route('quizzes.show', $item) : route('assignments.show', $item) }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Open') }}</a></td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        @endif
    </div>
</x-layouts.app>
